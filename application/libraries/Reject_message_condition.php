<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Matches a reject-message condition against product fields.
 *
 * Empty, null, {}, and [] match every product.
 * A rule is {"field","op","value"}. op is includes or equals.
 * Rules combine as {"and":[...]} or {"or":[...]}, and those groups may nest.
 */
#[\AllowDynamicProperties]
class Reject_message_condition {

	public function matches($condition, array $fields)
	{
		$node = $this->decode($condition);

		if ($node === NULL)
		{
			return TRUE;
		}

		return $this->match_node($node, $fields);
	}

	/**
	 * @return string|NULL error key, or NULL when the condition can be stored
	 */
	public function validate($condition)
	{
		if ($this->is_blank($condition))
		{
			return NULL;
		}

		$decoded = $this->decode_json($condition);

		if ($decoded === FALSE)
		{
			return 'invalid_json';
		}

		if ($decoded === NULL || $decoded === array())
		{
			return NULL;
		}

		return $this->validate_node($decoded);
	}

	public function canonical($condition)
	{
		if ($this->is_blank($condition))
		{
			return NULL;
		}

		$decoded = $this->decode_json($condition);

		if ($decoded === FALSE || $decoded === NULL || $decoded === array())
		{
			return NULL;
		}

		return json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
	}

	protected function decode($condition)
	{
		if ($this->is_blank($condition))
		{
			return NULL;
		}

		if (is_array($condition))
		{
			return $condition === array() ? NULL : $condition;
		}

		$decoded = $this->decode_json($condition);

		if ($decoded === FALSE || $decoded === NULL || $decoded === array())
		{
			return NULL;
		}

		return $decoded;
	}

	protected function decode_json($condition)
	{
		if (is_array($condition))
		{
			return $condition;
		}

		$decoded = json_decode(trim((string) $condition), TRUE);

		if (json_last_error() !== JSON_ERROR_NONE)
		{
			return FALSE;
		}

		return $decoded;
	}

	protected function is_blank($condition)
	{
		if ($condition === NULL || $condition === array())
		{
			return TRUE;
		}

		if ( ! is_string($condition))
		{
			return FALSE;
		}

		$value = trim($condition);

		return $value === '' || $value === '{}' || $value === '[]' || strcasecmp($value, 'null') === 0;
	}

	protected function validate_node($node)
	{
		if ( ! is_array($node))
		{
			return 'invalid_shape';
		}

		$group = $this->group_key($node);

		if ($group !== NULL)
		{
			if ( ! isset($node[$group]) || ! is_array($node[$group]) || $node[$group] === array())
			{
				return 'invalid_shape';
			}

			foreach ($node[$group] as $child)
			{
				$error = $this->validate_node($child);

				if ($error !== NULL)
				{
					return $error;
				}
			}

			return NULL;
		}

		if ( ! isset($node['field']) || trim((string) $node['field']) === '')
		{
			return 'missing_field';
		}

		$op = strtolower(trim((string) ($node['op'] ?? '')));

		if ($op !== 'includes' && $op !== 'equals' && $op !== 'is')
		{
			return 'unknown_op';
		}

		if ( ! array_key_exists('value', $node))
		{
			return 'missing_value';
		}

		if ($op === 'includes' && trim((string) $node['value']) === '')
		{
			return 'missing_value';
		}

		return NULL;
	}

	protected function match_node($node, array $fields)
	{
		if ( ! is_array($node))
		{
			return FALSE;
		}

		$group = $this->group_key($node);

		if ($group === 'and')
		{
			foreach ((array) $node['and'] as $child)
			{
				if ( ! $this->match_node($child, $fields))
				{
					return FALSE;
				}
			}

			return TRUE;
		}

		if ($group === 'or')
		{
			foreach ((array) $node['or'] as $child)
			{
				if ($this->match_node($child, $fields))
				{
					return TRUE;
				}
			}

			return FALSE;
		}

		return $this->match_rule($node, $fields);
	}

	protected function group_key(array $node)
	{
		$has_and = array_key_exists('and', $node);
		$has_or = array_key_exists('or', $node);

		if ($has_and === $has_or)
		{
			return NULL;
		}

		return $has_and ? 'and' : 'or';
	}

	protected function match_rule(array $rule, array $fields)
	{
		$field = trim((string) ($rule['field'] ?? ''));
		$op = strtolower(trim((string) ($rule['op'] ?? '')));
		$expected = trim((string) ($rule['value'] ?? ''));
		$actual = trim((string) ($fields[$field] ?? ''));

		if ($op === 'equals' || $op === 'is')
		{
			return $this->lower($actual) === $this->lower($expected);
		}

		if ($op === 'includes')
		{
			return $expected !== '' && $this->contains($actual, $expected);
		}

		return FALSE;
	}

	protected function contains($haystack, $needle)
	{
		if (function_exists('mb_stripos'))
		{
			return mb_stripos($haystack, $needle, 0, 'UTF-8') !== FALSE;
		}

		return stripos($haystack, $needle) !== FALSE;
	}

	protected function lower($value)
	{
		if (function_exists('mb_strtolower'))
		{
			return mb_strtolower($value, 'UTF-8');
		}

		return strtolower($value);
	}
}
