<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Draws a 2D barcode PNG for the symbol named by barcode_2d_type.
 */
#[\AllowDynamicProperties]
class Barcode_2d {

	public function png($type, $value)
	{
		$value = (string) $value;

		if (trim($value) === '')
		{
			return NULL;
		}

		$bcid = $this->symbol($type);

		if ($bcid === NULL)
		{
			return NULL;
		}

		$raw = $this->raw_bitmap($bcid, $value);

		if ($raw === NULL)
		{
			return $bcid === 'qrcode' ? $this->qr_png($value) : NULL;
		}

		require_once CI3_APPPATH.'libraries/Barcode_png.php';
		$barcode = new Barcode_png();

		return $barcode->bitmap_png($raw['width'], $raw['height'], $raw['bits'], 6, 4);
	}

	protected function symbol($type)
	{
		$key = preg_replace('/[^a-z0-9]/', '', strtolower((string) $type));
		$symbols = array(
			'qr'            => 'qrcode',
			'qrcode'        => 'qrcode',
			'datamatrix'   => 'datamatrix',
			'gs1datamatrix' => 'gs1datamatrix',
			'pdf417'        => 'pdf417',
			'aztec'         => 'azteccode',
			'azteccode'     => 'azteccode',
		);

		if ($key === '')
		{
			return 'qrcode';
		}

		return isset($symbols[$key]) ? $symbols[$key] : NULL;
	}

	protected function raw_bitmap($bcid, $value)
	{
		$node = $this->node_binary();
		$script = CI3_APPPATH.'libraries/barcode_2d_raw.js';
		$bwip = FCPATH.'assets/vendor/bwip-js/bwip-js-min.js';

		if ($node === NULL || ! is_file($script) || ! is_file($bwip))
		{
			return NULL;
		}

		$pipes = array();
		$process = proc_open(array($node, $script, $bwip), array(
			0 => array('pipe', 'r'),
			1 => array('pipe', 'w'),
			2 => array('pipe', 'w'),
		), $pipes, FCPATH, NULL, array('bypass_shell' => TRUE));

		if ( ! is_resource($process))
		{
			return NULL;
		}

		fwrite($pipes[0], json_encode(array(
			'bcid' => $bcid,
			'text' => $value,
		)));
		fclose($pipes[0]);
		$stdout = stream_get_contents($pipes[1]);
		fclose($pipes[1]);
		fclose($pipes[2]);
		proc_close($process);

		$decoded = json_decode((string) $stdout, TRUE);

		if ( ! is_array($decoded) || empty($decoded['ok']) || empty($decoded['bits']))
		{
			return NULL;
		}

		$bits = base64_decode((string) $decoded['bits'], TRUE);

		if ($bits === FALSE)
		{
			return NULL;
		}

		return array(
			'width'  => (int) $decoded['width'],
			'height' => (int) $decoded['height'],
			'bits'   => $bits,
		);
	}

	protected function qr_png($value)
	{
		require_once CI3_APPPATH.'libraries/Qr_png.php';
		$qr = new Qr_png();

		return $qr->png($value);
	}

	protected function node_binary()
	{
		$installed = 'C:\\Program Files\\nodejs\\node.exe';

		if (is_file($installed))
		{
			return $installed;
		}

		return 'node';
	}
}
