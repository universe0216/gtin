<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Load currency config once and return currency_options.
 */
function currency_options_raw()
{
	static $loaded = FALSE;
	static $options = NULL;
	$CI =& get_instance();

	if ( ! $loaded)
	{
		$CI->config->load('currency', FALSE, TRUE);
		$loaded = TRUE;
		$value = $CI->config->item('currency_options');
		$options = is_array($value) ? $value : array();
	}

	return $options;
}

/**
 * Allowed currency DB values.
 */
function currency_values()
{
	$values = array();

	foreach (currency_options_raw() as $option)
	{
		$value = trim((string) ($option['value'] ?? ''));

		if ($value !== '')
		{
			$values[] = $value;
		}
	}

	return $values;
}

/**
 * Localized label for a stored currency value.
 */
function currency_label($value)
{
	$value = trim((string) $value);

	if ($value === '')
	{
		return '';
	}

	foreach (currency_options_raw() as $option)
	{
		if ((string) ($option['value'] ?? '') !== $value)
		{
			continue;
		}

		$label_key = (string) ($option['label_key'] ?? '');

		if ($label_key !== '' && function_exists('app_line'))
		{
			$line = app_line($label_key);

			if ($line !== '')
			{
				return $line;
			}
		}

		return (string) ($option['label'] ?? $value);
	}

	return $value;
}

/**
 * Select options for organization forms (optionally with empty first row).
 */
function currency_select_options($include_empty = TRUE)
{
	$options = array();

	if ($include_empty)
	{
		$options[] = array('value' => '', 'label' => '');
	}

	foreach (currency_options_raw() as $option)
	{
		$value = (string) ($option['value'] ?? '');

		if ($value === '')
		{
			continue;
		}

		$options[] = array(
			'value' => $value,
			'label' => currency_label($value),
		);
	}

	return $options;
}

/**
 * Options for JS filters/renderers: value, label, cssClass.
 */
function currency_options_for_js()
{
	$options = array();

	foreach (currency_options_raw() as $option)
	{
		$value = (string) ($option['value'] ?? '');

		if ($value === '')
		{
			continue;
		}

		$options[] = array(
			'value'    => $value,
			'label'    => currency_label($value),
			'cssClass' => (string) ($option['css_class'] ?? ''),
		);
	}

	return $options;
}

/**
 * Words that mark a currency inside an imported price, in lookup order.
 * English Domestic/Foreign are always recognized. The active language
 * label is included when it differs, so a translated price still maps
 * to the configured 1 = domestic, 2 = foreign values.
 */
function price_currency_markers()
{
	$by_key = array();

	foreach (currency_options_raw() as $option)
	{
		$key = (string) ($option['label_key'] ?? '');
		$value = trim((string) ($option['value'] ?? ''));

		if ($key === '' || $value === '' || ! ctype_digit($value))
		{
			continue;
		}

		$by_key[$key] = (int) $value;
	}

	$words = array();
	$add = function ($word, $currency) use (&$words) {
		$word = trim((string) $word);

		if ($word === '' || $currency === NULL)
		{
			return;
		}

		$key = function_exists('mb_strtolower')
			? mb_strtolower($word, 'UTF-8')
			: strtolower($word);
		$words[$key] = array(
			'word'     => $word,
			'currency' => (int) $currency,
		);
	};

	if (isset($by_key['currency_domestic']))
	{
		$add('Domestic', $by_key['currency_domestic']);

		if (function_exists('app_line'))
		{
			$add(app_line('currency_domestic'), $by_key['currency_domestic']);
		}
	}

	if (isset($by_key['currency_foreign']))
	{
		$add('Foreign', $by_key['currency_foreign']);

		if (function_exists('app_line'))
		{
			$add(app_line('currency_foreign'), $by_key['currency_foreign']);
		}
	}

	return array_values($words);
}

/**
 * Split an imported price into a numeric amount and a currency code.
 *
 * "Domestic 10000" -> price 10000, currency 1.
 * "Foreign 150"    -> price 150, currency 2.
 * "2200"           -> price 2200, currency unchanged by the caller.
 * A price with no recognizable amount is kept as trimmed text.
 */
function price_standardize($value)
{
	$original = trim((string) $value);

	if ($original === '')
	{
		return array(
			'price'    => NULL,
			'currency' => NULL,
			'found'    => FALSE,
		);
	}

	$text = $original;
	$found_values = array();

	foreach (price_currency_markers() as $marker)
	{
		$pattern = '/(?<![[:alpha:]])'.preg_quote($marker['word'], '/').'(?![[:alpha:]])/iu';

		if ( ! preg_match($pattern, $text))
		{
			continue;
		}

		$found_values[(string) $marker['currency']] = (int) $marker['currency'];
		$text = preg_replace($pattern, ' ', $text);
	}

	$currency = NULL;
	$found = FALSE;

	if (count($found_values) === 1)
	{
		$found = TRUE;
		$currency = (int) reset($found_values);
	}

	$price = NULL;

	if (preg_match('/[-+]?(?:\d{1,3}(?:,\d{3})+|\d+)(?:\.\d+)?/', (string) $text, $matches))
	{
		$number = str_replace(',', '', $matches[0]);

		if (isset($number[0]) && $number[0] === '+')
		{
			$number = substr($number, 1);
		}

		$price = $number;
	}
	elseif ( ! $found)
	{
		$price = $original;
	}

	if (is_string($price) && $price !== '')
	{
		$price = function_exists('mb_substr')
			? mb_substr($price, 0, 255)
			: substr($price, 0, 255);
	}

	return array(
		'price'    => ($price === '' || $price === NULL) ? NULL : $price,
		'currency' => $currency,
		'found'    => $found,
	);
}

/**
 * Build CodeIgniter in_list rule including empty.
 */
function currency_in_list_rule()
{
	$values = currency_values();

	return 'in_list[,'.implode(',', $values).']';
}
