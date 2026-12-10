<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once CI3_APPPATH.'core/AuthenticatedController.php';

use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once CI3_APPPATH.'libraries/Spreadsheet_value_binder.php';

#[\AllowDynamicProperties]
class Tools extends AuthenticatedController {

	public function verify_checksum()
	{
		$data = array(
			'title'        => app_line('title_verify_checksum'),
			'nav_active'   => 'tools_verify_checksum',
			'page_scripts' => array('assets/js/verify_checksum.js'),
			'barcode_types' => barcode_checksum_type_options(),
		);

		$data['content'] = $this->load->view('tools/verify_checksum', $data, TRUE);
		$this->load->view('layouts/main', $data);
	}

	public function barcode_generator()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			$this->render_barcode_generator();
			return;
		}

		set_time_limit(120);

		$type = trim((string) $this->input->post('barcode_type', FALSE));
		$ai = trim((string) $this->input->post('gs1_ai', FALSE));
		$start = trim((string) $this->input->post('start_number', FALSE));
		$count = trim((string) $this->input->post('barcode_count', FALSE));
		$action = trim((string) $this->input->post('action', FALSE));
		$style = $this->requested_barcode_style('post');
		$posted = array(
			'barcode_type'  => $type,
			'gs1_ai'        => $ai,
			'start_number'  => $start,
			'barcode_count' => $count,
		);
		$posted = array_merge($posted, $style);
		$built = barcode_generator_symbols($type, $ai, $start, $count);

		if ( ! empty($built['error']))
		{
			$this->render_barcode_generator($this->generator_error_message($built['error'], $type), $posted);
			return;
		}

		if ($action === 'files')
		{
			$this->download_barcode_files($built, $style);
			return;
		}

		$this->download_barcode_numbers($built);
	}

	public function barcode_preview()
	{
		$type = trim((string) $this->input->get('barcode_type', FALSE));
		$ai = trim((string) $this->input->get('gs1_ai', FALSE));
		$start = trim((string) $this->input->get('start_number', FALSE));
		$style = $this->requested_barcode_style('get');
		$this->load->library('barcode_png');

		// A finished symbol (EAN-13 with its check digit, GS1-128 element string)
		// is drawn as given. A generator body still gets its check digit below.
		$png = $this->barcode_png->symbol_png($type, $start, $style);
		$label = $start;

		if ($png === NULL)
		{
			$built = barcode_generator_symbols($type, $ai, $start, 1);

			if ( ! empty($built['error']))
			{
				$this->preview_error($this->generator_error_message($built['error'], $type));
				return;
			}

			$label = $built['symbols'][0]['barcode'];
			$png = $this->barcode_png->png($type, $label, $style);
		}

		if ($png === NULL)
		{
			$this->preview_error(app_line('generator_render_failed'), 500);
			return;
		}

		$this->output
			->set_content_type('image/png')
			->set_header('Cache-Control: no-store')
			->set_header('X-Barcode: '.$label)
			->set_output($png);
	}

	protected function requested_barcode_style($method)
	{
		$this->load->library('barcode_png');
		$keys = array('bar_width', 'bar_height', 'padding_top', 'padding_right', 'padding_bottom', 'padding_left', 'font', 'font_size', 'letter_spacing', 'text_gap', 'scale', 'background', 'barcode_color');
		$input = array();

		foreach ($keys as $key)
		{
			$input[$key] = $method === 'post'
				? $this->input->post($key, FALSE)
				: $this->input->get($key, FALSE);
		}

		return $this->barcode_png->normalize_style($input);
	}

	protected function preview_error($message, $status = 400)
	{
		$this->output
			->set_status_header($status)
			->set_content_type('application/json')
			->set_output(json_encode(array(
				'success' => FALSE,
				'message' => $message,
			), JSON_UNESCAPED_UNICODE));
	}

	protected function render_barcode_generator($error = '', array $posted = array())
	{
		$this->load->library('barcode_png');
		$data = array(
			'title'          => app_line('title_barcode_generator'),
			'nav_active'     => 'tools_barcode_generator',
			'page_scripts'   => array('assets/js/barcode_generator.js'),
			'barcode_types'  => barcode_1d_type_options(),
			'barcode_fonts'  => $this->barcode_png->available_fonts(),
			'barcode_style'  => $this->barcode_png->default_style(),
			'error'          => $error,
			'posted'         => $posted,
		);

		$data['content'] = $this->load->view('tools/barcode_generator', $data, TRUE);
		$this->load->view('layouts/main', $data);
	}

	protected function generator_error_message($error, $type)
	{
		$length = barcode_generator_body_length($type);

		if ($error === 'length' && $length)
		{
			return app_line('generator_length', $length);
		}

		$messages = array(
			'type'   => app_line('generator_type'),
			'count'  => app_line('generator_count'),
			'limit'  => app_line('generator_limit'),
			'start'  => app_line('generator_start_required'),
			'ai'     => app_line('reg_gs1_ai_required'),
			'length' => app_line('generator_length_open'),
			'range'  => app_line('generator_range'),
		);

		return isset($messages[$error]) ? $messages[$error] : app_line('generator_failed');
	}

	protected function download_barcode_numbers(array $built)
	{
		if ( ! class_exists(Spreadsheet::class))
		{
			show_error(app_line('books_spreadsheet_missing'), 500);
		}

		Cell::setValueBinder(new Spreadsheet_value_binder());

		$spreadsheet = new Spreadsheet();
		$sheet = $spreadsheet->getActiveSheet();
		$sheet->setTitle('Barcodes');
		$headers = array(
			app_line('generator_col_number'),
			app_line('generator_col_barcode'),
			app_line('generator_col_check'),
		);
		$sheet->fromArray($headers, NULL, 'A1', TRUE);
		$row = 2;

		foreach ($built['symbols'] as $symbol)
		{
			$sheet->setCellValueExplicit('A'.$row, $symbol['number'], DataType::TYPE_STRING);
			$sheet->setCellValueExplicit('B'.$row, $symbol['barcode'], DataType::TYPE_STRING);
			$sheet->setCellValueExplicit('C'.$row, $symbol['check'], DataType::TYPE_STRING);
			$row++;
		}

		$sheet->getColumnDimension('A')->setWidth(28);
		$sheet->getColumnDimension('B')->setWidth(32);
		$sheet->getColumnDimension('C')->setWidth(14);
		$sheet->getStyle('A1:C1')->getFont()->setBold(TRUE);

		$prefix = $built['type_key'] === 'gs1128' ? 'gsrn-numbers-' : 'barcode-numbers-';
		$filename = $prefix.date('Y-m-d').'.xlsx';

		header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
		header('Content-Disposition: attachment; filename="'.$filename.'"');
		header('Cache-Control: max-age=0');

		$writer = new Xlsx($spreadsheet);
		$writer->save('php://output');
		$spreadsheet->disconnectWorksheets();
		exit;
	}

	protected function download_barcode_files(array $built, array $style = array())
	{
		if ( ! class_exists('ZipArchive'))
		{
			show_error(app_line('upload_zip_extension'), 500);
		}

		$this->load->library('barcode_png');

		$directory = rtrim(sys_get_temp_dir(), '\\/').DIRECTORY_SEPARATOR.'gtin-barcodes-'.uniqid('', TRUE);
		$zip_path = $directory.'.zip';

		if ( ! mkdir($directory, 0700, TRUE))
		{
			show_error(app_line('generator_failed'), 500);
		}

		$zip = new ZipArchive();

		if ($zip->open($zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE)
		{
			$this->remove_directory($directory);
			show_error(app_line('generator_failed'), 500);
		}

		$used_names = array();

		foreach ($built['symbols'] as $symbol)
		{
			$name = barcode_generator_filename($symbol['barcode']);
			$filename = $name.'.png';

			if (isset($used_names[$filename]))
			{
				$used_names[$filename]++;
				$filename = $name.'-'.$used_names[$filename].'.png';
			}
			else
			{
				$used_names[$filename] = 1;
			}

			$path = $directory.DIRECTORY_SEPARATOR.$filename;

			if ( ! $this->barcode_png->save($path, $built['type_key'], $symbol['barcode'], $style))
			{
				$zip->close();
				$this->remove_directory($directory);
				@unlink($zip_path);
				show_error(app_line('generator_render_failed'), 500);
			}

			$zip->addFile($path, $filename);
		}

		$zip->close();
		$this->remove_directory($directory);

		$prefix = $built['type_key'] === 'gs1128' ? 'gsrn-barcodes-' : 'barcodes-';
		$download = $prefix.date('Y-m-d').'.zip';

		header('Content-Type: application/zip');
		header('Content-Disposition: attachment; filename="'.$download.'"');
		header('Content-Length: '.filesize($zip_path));
		header('Cache-Control: max-age=0');
		readfile($zip_path);
		@unlink($zip_path);
		exit;
	}

	protected function remove_directory($directory)
	{
		if ( ! is_dir($directory))
		{
			return;
		}

		$files = scandir($directory);

		if ($files === FALSE)
		{
			return;
		}

		foreach ($files as $file)
		{
			if ($file === '.' || $file === '..')
			{
				continue;
			}

			$path = $directory.DIRECTORY_SEPARATOR.$file;

			if (is_file($path))
			{
				@unlink($path);
			}
		}

		@rmdir($directory);
	}
}
