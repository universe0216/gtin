<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Fills a registration Word template.
 * Placeholder names come from the registration document mapper settings.
 * Resize the two pictures in the product template. Do not delete them.
 */
#[\AllowDynamicProperties]
class Product_registration_doc {

	public function render($fields, $barcode_png, $barcode_2d_png)
	{
		return $this->render_template(
			CI3_APPPATH.'templates/product_registration.doc',
			$fields,
			array($barcode_png, $barcode_2d_png)
		);
	}

	public function render_template($template, $fields, $images = array())
	{
		if ( ! is_file($template))
		{
			throw new RuntimeException('Document template was not found.');
		}

		$values = array();
		$names = array();

		foreach ((array) $fields as $name => $value)
		{
			$name = trim((string) $name, " \t{}");

			if ($name === '' || ! preg_match('/^[A-Za-z0-9_]+$/', $name))
			{
				continue;
			}

			$names[] = $name;
			$values['{'.$name.'}'] = $this->xml_text($value);
		}

		return $this->fill_docx($template, $values, $images, $names);
	}

	protected function fill_docx($template, $values, $images, array $names = array())
	{
		$temp = tempnam(sys_get_temp_dir(), 'regdoc');

		if ($temp === FALSE || ! copy($template, $temp))
		{
			throw new RuntimeException('Unable to prepare the document.');
		}

		$zip = new ZipArchive();

		if ($zip->open($temp) !== TRUE)
		{
			@unlink($temp);
			throw new RuntimeException('Unable to open the document template.');
		}

		$entries = array();

		for ($index = 0; $index < $zip->numFiles; $index++)
		{
			$name = $zip->getNameIndex($index);
			$entries[$name] = $zip->getFromIndex($index);
		}

		$targets = $this->image_targets(
			isset($entries['word/document.xml']) ? $entries['word/document.xml'] : '',
			isset($entries['word/_rels/document.xml.rels']) ? $entries['word/_rels/document.xml.rels'] : ''
		);
		$zip->close();
		@unlink($temp);

		foreach ($images as $index => $binary)
		{
			if ($binary === NULL || $binary === '' || ! isset($targets[$index]))
			{
				continue;
			}

			$entries[$targets[$index]] = $binary;
		}

		if ($zip->open($temp, ZipArchive::CREATE) !== TRUE)
		{
			throw new RuntimeException('Unable to prepare the document.');
		}

		foreach ($entries as $name => $data)
		{
			if (preg_match('#^word/(document|header\d+|footer\d+|footnotes|endnotes)\.xml$#', $name))
			{
				$data = strtr($this->join_placeholders($data, $names), $values);
			}

			$zip->addFromString($name, $data);
		}

		$zip->close();
		$binary = file_get_contents($temp);
		@unlink($temp);

		if ($binary === FALSE)
		{
			throw new RuntimeException('Unable to prepare the document.');
		}

		return $binary;
	}

	protected function image_targets($document, $relationships)
	{
		$by_id = array();

		if (preg_match_all('/<Relationship\b[^>]*>/', (string) $relationships, $tags))
		{
			foreach ($tags[0] as $tag)
			{
				if (strpos($tag, '/image') === FALSE)
				{
					continue;
				}

				if ( ! preg_match('/\bId="([^"]+)"/', $tag, $id) || ! preg_match('/\bTarget="([^"]+)"/', $tag, $target))
				{
					continue;
				}

				$by_id[$id[1]] = $this->media_path($target[1]);
			}
		}

		$ordered = array();

		if (preg_match_all('/\br:embed="([^"]+)"/', (string) $document, $embeds))
		{
			foreach ($embeds[1] as $id)
			{
				if (isset($by_id[$id]))
				{
					$ordered[] = $by_id[$id];
				}
			}
		}

		return $ordered;
	}

	protected function media_path($target)
	{
		$target = str_replace('\\', '/', $target);
		$target = preg_replace('#^(\.\./)+#', '', $target);

		if (strpos($target, 'word/') !== 0)
		{
			$target = 'word/'.ltrim($target, '/');
		}

		return $target;
	}

	protected function join_placeholders($xml, array $names = array())
	{
		if ( ! $names)
		{
			$names = array('factory_name', 'product_name', 'standard', 'date');
		}

		foreach ($names as $name)
		{
			$name = trim((string) $name, " \t{}");

			if ($name === '' || ! preg_match('/^[A-Za-z0-9_]+$/', $name))
			{
				continue;
			}

			$parts = array();

			foreach (str_split($name) as $char)
			{
				$parts[] = preg_quote($char, '/');
			}

			$gap = '(?:<[^>]*>|\s)*';
			$xml = preg_replace('/\{'.$gap.implode($gap, $parts).$gap.'\}/', '{'.$name.'}', $xml);
		}

		return $xml;
	}

	protected function xml_text($value)
	{
		return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
	}
}
