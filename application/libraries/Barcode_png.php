<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Draws 1D barcode PNG files. GS1-128 is Code 128 with a leading FNC1.
 * png() and matrix_png() return PNG bytes for registration and product downloads.
 */
#[\AllowDynamicProperties]
class Barcode_png {

	public function png($type, $value, array $options = array())
	{
		$value = trim((string) $value);

		if ($value === '')
		{
			return NULL;
		}

		$key = function_exists('barcode_normalize_1d_type')
			? barcode_normalize_1d_type($type)
			: strtolower(preg_replace('/[\s\-]+/', '', trim((string) $type)));

		if ($key === '')
		{
			$key = 'code128';
		}

		$style = $this->normalize_style($options);
		$drawn = $this->draw($key, $value, $style);

		if ($drawn === NULL && $key !== 'code128')
		{
			$drawn = $this->draw('code128', $value, $style);
		}

		if ($drawn === NULL)
		{
			return NULL;
		}

		return $this->png_binary($drawn);
	}

	/**
	 * Draw this type only. Unlike png(), an EAN-13 body is not redrawn as Code 128.
	 */
	public function symbol_png($type, $value, array $options = array())
	{
		$value = trim((string) $value);
		$key = function_exists('barcode_normalize_1d_type')
			? barcode_normalize_1d_type($type)
			: strtolower(preg_replace('/[\s\-]+/', '', trim((string) $type)));

		if ($value === '' || $key === '')
		{
			return NULL;
		}

		$drawn = $this->draw($key, $value, $this->normalize_style($options));

		return $drawn === NULL ? NULL : $this->png_binary($drawn);
	}

	public function matrix_png($modules, $scale = 6, $quiet = 4)
	{
		$modules = array_values($modules);
		$count = count($modules);

		if ($count < 1 || ! isset($modules[0]) || ! is_array($modules[0]))
		{
			return NULL;
		}

		$scale = max(1, (int) $scale);
		$quiet = max(0, (int) $quiet);
		$size = $count + $quiet * 2;
		$pixels = $size * $scale;
		$image = imagecreatetruecolor($pixels, $pixels);

		if ($image === FALSE)
		{
			return NULL;
		}

		$white = imagecolorallocate($image, 255, 255, 255);
		$black = imagecolorallocate($image, 0, 0, 0);
		imagefill($image, 0, 0, $white);

		for ($y = 0; $y < $count; $y++)
		{
			$row = $modules[$y];

			for ($x = 0; $x < $count; $x++)
			{
				if (empty($row[$x]))
				{
					continue;
				}

				$left = ($x + $quiet) * $scale;
				$top = ($y + $quiet) * $scale;
				imagefilledrectangle($image, $left, $top, $left + $scale - 1, $top + $scale - 1, $black);
			}
		}

		return $this->png_binary($image);
	}

	/**
	 * Draw a rectangular module bitmap. $bits is one byte per module, row by row.
	 */
	public function bitmap_png($width, $height, $bits, $scale = 6, $quiet = 4)
	{
		$width = (int) $width;
		$height = (int) $height;
		$scale = max(1, (int) $scale);
		$quiet = max(0, (int) $quiet);
		$bits = (string) $bits;

		if ($width < 1 || $height < 1 || strlen($bits) < $width * $height)
		{
			return NULL;
		}

		$pixels_w = ($width + $quiet * 2) * $scale;
		$pixels_h = ($height + $quiet * 2) * $scale;

		if ($pixels_w > 5000 || $pixels_h > 5000)
		{
			return NULL;
		}

		$image = imagecreatetruecolor($pixels_w, $pixels_h);

		if ($image === FALSE)
		{
			return NULL;
		}

		$white = imagecolorallocate($image, 255, 255, 255);
		$black = imagecolorallocate($image, 0, 0, 0);
		imagefill($image, 0, 0, $white);

		for ($y = 0; $y < $height; $y++)
		{
			$row = $y * $width;

			for ($x = 0; $x < $width; $x++)
			{
				if ($bits[$row + $x] === "\x00")
				{
					continue;
				}

				$left = ($x + $quiet) * $scale;
				$top = ($y + $quiet) * $scale;
				imagefilledrectangle($image, $left, $top, $left + $scale - 1, $top + $scale - 1, $black);
			}
		}

		return $this->png_binary($image);
	}

	public function save($path, $type_key, $barcode, array $options = array())
	{
		$drawn = $this->draw($type_key, $barcode, $this->normalize_style($options));

		if ($drawn === NULL)
		{
			return FALSE;
		}

		$saved = imagepng($drawn, $path);
		imagedestroy($drawn);

		return $saved;
	}

	/**
	 * Module widths beginning with a black bar, for comparison with a reference renderer.
	 */
	public function module_widths($type_key, $barcode)
	{
		$modules = $this->modules($type_key, $barcode);

		if ($modules === NULL || $modules['mode'] !== 'widths')
		{
			return NULL;
		}

		return $modules['units'];
	}

	protected function png_binary($image)
	{
		ob_start();
		imagepng($image);
		$binary = ob_get_clean();
		imagedestroy($image);

		return is_string($binary) && $binary !== '' ? $binary : NULL;
	}

	/**
	 * Defaults for line size, outer padding, and the human-readable font.
	 */
	public function default_style()
	{
		$fonts = $this->available_fonts();
		$font = isset($fonts['arial']) ? 'arial' : (string) key($fonts);

		return array(
			'bar_width'       => 2,
			'bar_height'      => 78,
			'padding_top'     => 8,
			'padding_right'   => 8,
			'padding_bottom'  => 8,
			'padding_left'    => 8,
			'font'            => $font,
			'font_size'       => 14,
			'letter_spacing'  => 0,
			'text_gap'        => 6,
			'scale'           => 1,
			'background'      => '#ffffff',
			'barcode_color'   => '#000000',
		);
	}

	/**
	 * Fonts installed on this machine that can be used for the human-readable digits.
	 */
	public function available_fonts()
	{
		$fonts = array();

		foreach ($this->font_catalog() as $key => $font)
		{
			if ($this->font_file($key) !== NULL)
			{
				$fonts[$key] = $font['label'];
			}
		}

		return $fonts;
	}

	/**
	 * Clamp a requested drawing style. Unknown fonts fall back to the default face.
	 */
	public function normalize_style(array $input)
	{
		$defaults = $this->default_style();
		$font = strtolower(trim((string) (isset($input['font']) ? $input['font'] : '')));

		if ($font === '' || $this->font_file($font) === NULL)
		{
			$font = $defaults['font'];
		}

		return array(
			'bar_width'      => $this->clamp_int(isset($input['bar_width']) ? $input['bar_width'] : NULL, 1, 8, $defaults['bar_width']),
			'bar_height'     => $this->clamp_int(isset($input['bar_height']) ? $input['bar_height'] : NULL, 24, 400, $defaults['bar_height']),
			'padding_top'    => $this->clamp_int(isset($input['padding_top']) ? $input['padding_top'] : NULL, 0, 80, $defaults['padding_top']),
			'padding_right'  => $this->clamp_int(isset($input['padding_right']) ? $input['padding_right'] : NULL, 0, 80, $defaults['padding_right']),
			'padding_bottom' => $this->clamp_int(isset($input['padding_bottom']) ? $input['padding_bottom'] : NULL, 0, 80, $defaults['padding_bottom']),
			'padding_left'   => $this->clamp_int(isset($input['padding_left']) ? $input['padding_left'] : NULL, 0, 80, $defaults['padding_left']),
			'font'           => $font,
			'font_size'      => $this->clamp_int(isset($input['font_size']) ? $input['font_size'] : NULL, 8, 72, $defaults['font_size']),
			'letter_spacing' => $this->clamp_int(isset($input['letter_spacing']) ? $input['letter_spacing'] : NULL, -40, 80, $defaults['letter_spacing']),
			'text_gap'       => $this->clamp_int(isset($input['text_gap']) ? $input['text_gap'] : NULL, 0, 80, $defaults['text_gap']),
			'scale'          => $this->clamp_float(isset($input['scale']) ? $input['scale'] : NULL, 0.25, 4, $defaults['scale']),
			'background'     => $this->normalize_color(isset($input['background']) ? $input['background'] : NULL, $defaults['background']),
			'barcode_color'  => $this->normalize_color(isset($input['barcode_color']) ? $input['barcode_color'] : NULL, $defaults['barcode_color']),
		);
	}

	protected function draw($type_key, $barcode, array $style)
	{
		$modules = $this->modules($type_key, $barcode);

		if ($modules === NULL)
		{
			return NULL;
		}

		$style = $this->apply_scale($style);

		if ($type_key === 'ean13' && $modules['mode'] === 'bits')
		{
			return $this->draw_ean13($barcode, $modules['units'], $style);
		}

		return $this->draw_bars($type_key, $barcode, $modules, $style);
	}

	/**
	 * EAN-13: the first digit sits in the left quiet zone, and the guard bars
	 * at the start, center, and end extend below the other bars.
	 */
	protected function draw_ean13($barcode, $bits, array $style)
	{
		$module = $style['bar_width'];
		$bar_height = $style['bar_height'];
		$font = $this->font_file($style['font']);
		$first = $barcode[0];
		$left_text = substr($barcode, 1, 6);
		$right_text = substr($barcode, 7, 6);
		$font_size = $style['font_size'];
		$digit = $this->text_metrics($font, $font_size, '0');
		$cell = max(1, max(7 * $module, $digit['width'] + max(1, (int) round($module / 2))) + $style['letter_spacing']);
		$left_quiet = max(11 * $module, $cell + $module);
		$right_quiet = 7 * $module;
		$letter_height = max(1, $digit['ascent'] + $digit['descent']);
		$text_gap = $style['text_gap'];
		$extension = $text_gap + (int) ceil($letter_height / 2);
		$bars_width = strlen($bits) * $module;
		$width = $style['padding_left'] + $left_quiet + $bars_width + $right_quiet + $style['padding_right'];
		$height = $style['padding_top'] + $bar_height + $text_gap + $letter_height + $style['padding_bottom'];
		$image = $this->blank_image($width, $height, $style['background']);

		if ($image === NULL)
		{
			return NULL;
		}

		$black = $this->allocate_color($image, $style['barcode_color']);
		$bars_left = $style['padding_left'] + $left_quiet;
		$bars_top = $style['padding_top'];
		$normal_bottom = $bars_top + $bar_height - 1;
		$guard_bottom = $bars_top + $bar_height + $extension - 1;
		$length = strlen($bits);

		for ($index = 0; $index < $length; $index++)
		{
			if ($bits[$index] !== '1')
			{
				continue;
			}

			$is_guard = $index < 3 || ($index >= 45 && $index <= 49) || $index >= 92;
			$x = $bars_left + $index * $module;
			$bottom = $is_guard ? $guard_bottom : $normal_bottom;
			imagefilledrectangle($image, $x, $bars_top, $x + $module - 1, $bottom, $black);
		}

		$baseline = $bars_top + $bar_height + $text_gap + $digit['ascent'];
		$left_origin = $bars_left + 3 * $module + (int) ((42 * $module - 6 * $cell) / 2);
		$right_origin = $bars_left + 50 * $module + (int) ((42 * $module - 6 * $cell) / 2);
		$this->draw_spaced_digits($image, $font, $font_size, $bars_left - $cell, $cell, $baseline, $black, $first);
		$this->draw_spaced_digits($image, $font, $font_size, $left_origin, $cell, $baseline, $black, $left_text);
		$this->draw_spaced_digits($image, $font, $font_size, $right_origin, $cell, $baseline, $black, $right_text);

		return $image;
	}

	/**
	 * Draw each digit centered in the same width so the spacing does not follow the font.
	 */
	protected function draw_spaced_digits($image, $font, $size, $origin_x, $cell, $baseline, $color, $text)
	{
		$length = strlen($text);

		for ($index = 0; $index < $length; $index++)
		{
			$box = $this->text_metrics($font, $size, $text[$index]);
			$x = $origin_x + $index * $cell + (int) (($cell - $box['width']) / 2);
			$this->draw_text($image, $font, $size, $x, $baseline, $color, $text[$index]);
		}
	}

	protected function tracked_text_width($font, $size, $text, $spacing)
	{
		$length = strlen((string) $text);
		$width = 0;

		for ($index = 0; $index < $length; $index++)
		{
			$width += $this->text_metrics($font, $size, $text[$index])['width'];

			if ($index + 1 < $length)
			{
				$width += $spacing;
			}
		}

		return $width;
	}

	protected function draw_tracked_text($image, $font, $size, $x, $baseline, $color, $text, $spacing)
	{
		$length = strlen((string) $text);
		$cursor = (int) $x;
		$parenthesis_shift = $this->parenthesis_shift($font, $size);

		for ($index = 0; $index < $length; $index++)
		{
			$character = $text[$index];
			$y = $baseline;

			if ($character === '(' || $character === ')')
			{
				$y += $parenthesis_shift;
			}

			$this->draw_text($image, $font, $size, $cursor, $y, $color, $character);
			$cursor += $this->text_metrics($font, $size, $character)['width'];

			if ($index + 1 < $length)
			{
				$cursor += $spacing;
			}
		}
	}

	/**
	 * Move parentheses so their vertical center matches the center of a digit.
	 */
	protected function parenthesis_shift($font, $size)
	{
		if ($font === NULL)
		{
			return 0;
		}

		$digit = imagettfbbox($size, 0, $font, '0');
		$paren = imagettfbbox($size, 0, $font, '(');
		$digit_ys = array($digit[1], $digit[3], $digit[5], $digit[7]);
		$paren_ys = array($paren[1], $paren[3], $paren[5], $paren[7]);

		return (int) round(((min($digit_ys) + max($digit_ys)) - (min($paren_ys) + max($paren_ys))) / 2);
	}

	protected function draw_bars($type_key, $barcode, array $modules, array $style)
	{
		$module = $style['bar_width'];
		$bar_height = $style['bar_height'];
		$font = $this->font_file($style['font']);
		$font_size = $style['font_size'];
		$caption = (string) $barcode;
		$metrics = $this->text_metrics($font, $font_size, $caption);
		$tracked_width = $this->tracked_text_width($font, $font_size, $caption, $style['letter_spacing']);
		$quiet = 10 * $module;
		$frame = $type_key === 'itf14' ? max((int) round(4 * $style['scale']), $module * 2) : 0;
		$text_gap = max($style['text_gap'], $frame);
		$bar_units = $modules['mode'] === 'widths' ? array_sum($modules['units']) : strlen($modules['units']);
		$bars_width = $quiet * 2 + $bar_units * $module;
		$text_width = $tracked_width + (int) round(20 * $style['scale']);
		$content_width = max($bars_width, $text_width);
		$width = $style['padding_left'] + $content_width + $style['padding_right'];
		$height = $style['padding_top'] + $bar_height + $text_gap + $metrics['ascent'] + $metrics['descent'] + $style['padding_bottom'];
		$image = $this->blank_image($width, $height, $style['background']);

		if ($image === NULL)
		{
			return NULL;
		}

		$black = $this->allocate_color($image, $style['barcode_color']);
		$offset = (int) (($content_width - $bars_width) / 2);
		$x = $style['padding_left'] + $offset + $quiet;
		$top = $style['padding_top'];

		if ($modules['mode'] === 'widths')
		{
			$bar = TRUE;

			foreach ($modules['units'] as $unit)
			{
				$pixels = $unit * $module;

				if ($bar)
				{
					imagefilledrectangle($image, $x, $top, $x + $pixels - 1, $top + $bar_height - 1, $black);
				}

				$x += $pixels;
				$bar = ! $bar;
			}
		}
		else
		{
			$length = strlen($modules['units']);

			for ($index = 0; $index < $length; $index++)
			{
				if ($modules['units'][$index] === '1')
				{
					imagefilledrectangle($image, $x, $top, $x + $module - 1, $top + $bar_height - 1, $black);
				}

				$x += $module;
			}
		}

		if ($frame > 0)
		{
			$box_left = $style['padding_left'] + $offset - $frame;
			$box_right = $box_left + $bars_width + $frame * 2 - 1;
			$box_top = $top - $frame;
			$box_bottom = $top + $bar_height + $frame - 1;
			imagefilledrectangle($image, $box_left, $box_top, $box_right, $box_top + $frame - 1, $black);
			imagefilledrectangle($image, $box_left, $top + $bar_height, $box_right, $box_bottom, $black);
			imagefilledrectangle($image, $box_left, $box_top, $box_left + $frame - 1, $box_bottom, $black);
			imagefilledrectangle($image, $box_right - $frame + 1, $box_top, $box_right, $box_bottom, $black);
		}

		$baseline = $top + $bar_height + $text_gap + $metrics['ascent'];
		$text_x = $style['padding_left'] + (int) (($content_width - $tracked_width) / 2);
		$this->draw_tracked_text($image, $font, $font_size, $text_x, $baseline, $black, $caption, $style['letter_spacing']);

		return $image;
	}

	protected function blank_image($width, $height, $background = '#ffffff')
	{
		$width = (int) $width;
		$height = (int) $height;

		if ($width < 1 || $height < 1 || $width > 5000 || $height > 5000)
		{
			return NULL;
		}

		$image = imagecreatetruecolor($width, $height);

		if ($image === FALSE)
		{
			return NULL;
		}

		imagefill($image, 0, 0, $this->allocate_color($image, $background));

		return $image;
	}

	protected function normalize_color($value, $default)
	{
		$hex = strtolower(ltrim(trim((string) $value), '#'));

		if (preg_match('/^[0-9a-f]{3}$/', $hex))
		{
			return '#'.$hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
		}

		if (preg_match('/^[0-9a-f]{6}$/', $hex))
		{
			return '#'.$hex;
		}

		return $default;
	}

	protected function allocate_color($image, $hex)
	{
		$hex = ltrim($hex, '#');

		return imagecolorallocate(
			$image,
			hexdec(substr($hex, 0, 2)),
			hexdec(substr($hex, 2, 2)),
			hexdec(substr($hex, 4, 2))
		);
	}

	protected function draw_text($image, $font, $size, $x, $baseline, $color, $text)
	{
		$text = (string) $text;

		if ($text === '')
		{
			return;
		}

		if ($font === NULL)
		{
			imagestring($image, 3, (int) $x, (int) ($baseline - imagefontheight(3)), $text, $color);
			return;
		}

		$box = imagettfbbox($size, 0, $font, $text);
		$min_x = min($box[0], $box[2], $box[4], $box[6]);
		imagettftext($image, $size, 0, (int) ($x - $min_x), (int) $baseline, $color, $font, $text);
	}

	protected function text_metrics($font, $size, $text)
	{
		if ($font === NULL)
		{
			$height = imagefontheight(3);

			return array(
				'width'   => imagefontwidth(3) * strlen((string) $text),
				'ascent'  => $height,
				'descent' => 0,
			);
		}

		$box = imagettfbbox($size, 0, $font, $text === '' ? ' ' : $text);
		$xs = array($box[0], $box[2], $box[4], $box[6]);
		$ys = array($box[1], $box[3], $box[5], $box[7]);

		return array(
			'width'   => (int) (max($xs) - min($xs)),
			'ascent'  => (int) abs(min($ys)),
			'descent' => (int) max(0, max($ys)),
		);
	}

	/**
	 * Turn the requested scale into whole pixels while keeping the same proportions.
	 */
	protected function apply_scale(array $style)
	{
		$scale = $style['scale'];
		$style['bar_width'] = max(1, (int) round($style['bar_width'] * $scale));
		$style['bar_height'] = max(1, (int) round($style['bar_height'] * $scale));
		$style['padding_top'] = max(0, (int) round($style['padding_top'] * $scale));
		$style['padding_right'] = max(0, (int) round($style['padding_right'] * $scale));
		$style['padding_bottom'] = max(0, (int) round($style['padding_bottom'] * $scale));
		$style['padding_left'] = max(0, (int) round($style['padding_left'] * $scale));
		$style['font_size'] = max(6, (int) round($style['font_size'] * $scale));
		$style['letter_spacing'] = (int) round($style['letter_spacing'] * $scale);
		$style['text_gap'] = max(0, (int) round($style['text_gap'] * $scale));

		return $style;
	}

	protected function clamp_int($value, $min, $max, $default)
	{
		if ($value === NULL || $value === '' || ! is_numeric($value))
		{
			return $default;
		}

		return max($min, min($max, (int) $value));
	}

	protected function clamp_float($value, $min, $max, $default)
	{
		if ($value === NULL || $value === '' || ! is_numeric($value))
		{
			return $default;
		}

		return round(max($min, min($max, (float) $value)), 2);
	}

	protected function modules($type_key, $barcode)
	{
		$barcode = trim((string) $barcode);

		if ($type_key === 'gs1128')
		{
			$digits = preg_replace('/\D/', '', $barcode);

			if ($digits === '' || strlen($digits) % 2 !== 0)
			{
				return NULL;
			}

			$codes = array(105, 102);

			for ($index = 0; $index < strlen($digits); $index += 2)
			{
				$codes[] = (int) substr($digits, $index, 2);
			}

			return array('mode' => 'widths', 'units' => $this->code128_widths($codes));
		}

		if ($type_key === 'code128')
		{
			if ($barcode === '')
			{
				return NULL;
			}

			if (preg_match('/^\d+$/', $barcode) && strlen($barcode) % 2 === 0)
			{
				$codes = array(105);

				for ($index = 0; $index < strlen($barcode); $index += 2)
				{
					$codes[] = (int) substr($barcode, $index, 2);
				}
			}
			else
			{
				$codes = array(104);
				$length = strlen($barcode);

				for ($index = 0; $index < $length; $index++)
				{
					$value = ord($barcode[$index]) - 32;

					if ($value < 0 || $value > 95)
					{
						return NULL;
					}

					$codes[] = $value;
				}
			}

			return array('mode' => 'widths', 'units' => $this->code128_widths($codes));
		}

		if ($type_key === 'ean13')
		{
			if ( ! preg_match('/^\d{13}$/', $barcode))
			{
				return NULL;
			}

			return array('mode' => 'bits', 'units' => $this->ean13_bits($barcode));
		}

		if ($type_key === 'itf14')
		{
			if ( ! preg_match('/^\d{14}$/', $barcode))
			{
				return NULL;
			}

			return array('mode' => 'widths', 'units' => $this->itf14_widths($barcode));
		}

		if ($type_key === 'code39')
		{
			return array('mode' => 'widths', 'units' => $this->code39_widths($barcode));
		}

		return NULL;
	}

	protected function code128_widths(array $codes)
	{
		$sum = $codes[0];
		$count = count($codes);

		for ($index = 1; $index < $count; $index++)
		{
			$sum += $codes[$index] * $index;
		}

		$codes[] = $sum % 103;
		$codes[] = 106;
		$widths = array();

		foreach ($codes as $code)
		{
			foreach ($this->code128_pattern($code) as $width)
			{
				$widths[] = $width;
			}
		}

		return $widths;
	}

	protected function code128_pattern($code)
	{
		static $patterns = array(
			0 => '212222', 1 => '222122', 2 => '222221', 3 => '121223', 4 => '121322', 5 => '131222',
			6 => '122213', 7 => '122312', 8 => '132212', 9 => '221213', 10 => '221312', 11 => '231212',
			12 => '112232', 13 => '122132', 14 => '122231', 15 => '113222', 16 => '123122', 17 => '123221',
			18 => '223211', 19 => '221132', 20 => '221231', 21 => '213212', 22 => '223112', 23 => '312131',
			24 => '311222', 25 => '321122', 26 => '321221', 27 => '312212', 28 => '322112', 29 => '322211',
			30 => '212123', 31 => '212321', 32 => '232121', 33 => '111323', 34 => '131123', 35 => '131321',
			36 => '112313', 37 => '132113', 38 => '132311', 39 => '211313', 40 => '231113', 41 => '231311',
			42 => '112133', 43 => '112331', 44 => '132131', 45 => '113123', 46 => '113321', 47 => '133121',
			48 => '313121', 49 => '211331', 50 => '231131', 51 => '213113', 52 => '213311', 53 => '213131',
			54 => '311123', 55 => '311321', 56 => '331121', 57 => '312113', 58 => '312311', 59 => '332111',
			60 => '314111', 61 => '221411', 62 => '431111', 63 => '111224', 64 => '111422', 65 => '121124',
			66 => '121421', 67 => '141122', 68 => '141221', 69 => '112214', 70 => '112412', 71 => '122114',
			72 => '122411', 73 => '142112', 74 => '142211', 75 => '241211', 76 => '221114', 77 => '413111',
			78 => '241112', 79 => '134111', 80 => '111242', 81 => '121142', 82 => '121241', 83 => '114212',
			84 => '124112', 85 => '124211', 86 => '411212', 87 => '421112', 88 => '421211', 89 => '212141',
			90 => '214121', 91 => '412121', 92 => '111143', 93 => '111341', 94 => '131141', 95 => '114113',
			96 => '114311', 97 => '411113', 98 => '411311', 99 => '113141', 100 => '114131', 101 => '311141',
			102 => '411131', 103 => '211412', 104 => '211214', 105 => '211232', 106 => '2331112',
		);
		$pattern = isset($patterns[$code]) ? $patterns[$code] : '';
		$widths = array();
		$length = strlen($pattern);

		for ($index = 0; $index < $length; $index++)
		{
			$widths[] = (int) $pattern[$index];
		}

		return $widths;
	}

	protected function ean13_bits($barcode)
	{
		$parity = array(
			'0' => 'LLLLLL', '1' => 'LLGLGG', '2' => 'LLGGLG', '3' => 'LLGGGL', '4' => 'LGLLGG',
			'5' => 'LGGLLG', '6' => 'LGGGLL', '7' => 'LGLGLG', '8' => 'LGLGGL', '9' => 'LGGLGL',
		);
		$left = array(
			'L' => array(
				'0' => '0001101', '1' => '0011001', '2' => '0010011', '3' => '0111101', '4' => '0100011',
				'5' => '0110001', '6' => '0101111', '7' => '0111011', '8' => '0110111', '9' => '0001011',
			),
			'G' => array(
				'0' => '0100111', '1' => '0110011', '2' => '0011011', '3' => '0100001', '4' => '0011101',
				'5' => '0111001', '6' => '0000101', '7' => '0010001', '8' => '0001001', '9' => '0010111',
			),
		);
		$right = array(
			'0' => '1110010', '1' => '1100110', '2' => '1101100', '3' => '1000010', '4' => '1011100',
			'5' => '1001110', '6' => '1010000', '7' => '1000100', '8' => '1001000', '9' => '1110100',
		);
		$bits = '101';
		$pattern = $parity[$barcode[0]];

		for ($index = 1; $index <= 6; $index++)
		{
			$set = $pattern[$index - 1];
			$bits .= $left[$set][$barcode[$index]];
		}

		$bits .= '01010';

		for ($index = 7; $index <= 12; $index++)
		{
			$bits .= $right[$barcode[$index]];
		}

		return $bits.'101';
	}

	protected function itf14_widths($barcode)
	{
		$patterns = array(
			'0' => 'nnwwn', '1' => 'wnnnw', '2' => 'nwnnw', '3' => 'wwnnn', '4' => 'nnwnw',
			'5' => 'wnwnn', '6' => 'nwwnn', '7' => 'nnnww', '8' => 'wnnwn', '9' => 'nwnwn',
		);
		$widths = array(1, 1, 1, 1);

		for ($index = 0; $index < 14; $index += 2)
		{
			$bars = $patterns[$barcode[$index]];
			$spaces = $patterns[$barcode[$index + 1]];

			for ($element = 0; $element < 5; $element++)
			{
				$widths[] = $bars[$element] === 'w' ? 2 : 1;
				$widths[] = $spaces[$element] === 'w' ? 2 : 1;
			}
		}

		$widths[] = 2;
		$widths[] = 1;
		$widths[] = 1;

		return $widths;
	}

	protected function code39_widths($barcode)
	{
		$patterns = array(
			'0' => 'nnwwnnwnn', '1' => 'wnnwnnnnw', '2' => 'nnwwnnnnw', '3' => 'wnwwnnnnn',
			'4' => 'nnnwwnnnw', '5' => 'wnnwwnnnn', '6' => 'nnwwwnnnn', '7' => 'nnnwnnwnw',
			'8' => 'wnnwnnwnn', '9' => 'nnwwnnwnn', '*' => 'nwnnwnwnn',
		);
		$text = '*'.strtoupper($barcode).'*';
		$widths = array();
		$length = strlen($text);

		for ($index = 0; $index < $length; $index++)
		{
			$character = $text[$index];

			if ( ! isset($patterns[$character]))
			{
				return array();
			}

			$pattern = $patterns[$character];

			for ($element = 0; $element < 9; $element++)
			{
				$widths[] = $pattern[$element] === 'w' ? 3 : 1;
			}

			$widths[] = 1;
		}

		return $widths;
	}

	protected function font_catalog()
	{
		return array(
			'arial'    => array('label' => 'Arial', 'paths' => array('C:\\Windows\\Fonts\\arial.ttf', '/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf')),
			'calibri'  => array('label' => 'Calibri', 'paths' => array('C:\\Windows\\Fonts\\calibri.ttf')),
			'times'    => array('label' => 'Times New Roman', 'paths' => array('C:\\Windows\\Fonts\\times.ttf', '/usr/share/fonts/truetype/liberation/LiberationSerif-Regular.ttf')),
			'courier'  => array('label' => 'Courier New', 'paths' => array('C:\\Windows\\Fonts\\cour.ttf', '/usr/share/fonts/truetype/liberation/LiberationMono-Regular.ttf')),
			'georgia'  => array('label' => 'Georgia', 'paths' => array('C:\\Windows\\Fonts\\georgia.ttf')),
			'verdana'  => array('label' => 'Verdana', 'paths' => array('C:\\Windows\\Fonts\\verdana.ttf')),
			'tahoma'   => array('label' => 'Tahoma', 'paths' => array('C:\\Windows\\Fonts\\tahoma.ttf')),
			'segoe'    => array('label' => 'Segoe UI', 'paths' => array('C:\\Windows\\Fonts\\segoeui.ttf')),
			'consolas' => array('label' => 'Consolas', 'paths' => array('C:\\Windows\\Fonts\\consola.ttf')),
			'ocrb'     => array('label' => 'OCR-B', 'paths' => array('C:\\Windows\\Fonts\\ocrb.ttf', 'C:\\Windows\\Fonts\\OCRB.TTF', 'C:\\Windows\\Fonts\\OCRAEXT.TTF')),
		);
	}

	protected function font_file($key)
	{
		$catalog = $this->font_catalog();
		$key = strtolower(trim((string) $key));

		if ( ! isset($catalog[$key]))
		{
			return NULL;
		}

		foreach ($catalog[$key]['paths'] as $path)
		{
			if (is_file($path))
			{
				return $path;
			}
		}

		return NULL;
	}
}
