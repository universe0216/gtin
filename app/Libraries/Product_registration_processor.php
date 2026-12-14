<?php
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\IOFactory;

#[\AllowDynamicProperties]
class Product_registration_processor {

	protected $CI;
	protected $storage_root;

	public function __construct()
	{
		$this->CI =& get_instance();
		$this->storage_root = FCPATH.'storage'.DIRECTORY_SEPARATOR;
	}

	public function process_uploads($files, $account_id)
	{
		if (empty($files))
		{
			throw new RuntimeException(app_line('upload_no_files'));
		}

		$normalized = $this->filter_product_uploads($this->normalize_uploaded_files($files));

		if (empty($normalized))
		{
			throw new RuntimeException(app_line('upload_no_valid_product_file'));
		}

		$this->assign_procedure_numbers($normalized);
		$this->validate_no_duplicate_registrations($normalized);

		$month_dir = $this->storage_root.date('Y-m').DIRECTORY_SEPARATOR;
		$this->ensure_directory($month_dir);

		$results = array(
			'registrations' => array(),
			'tabs'          => array(),
			'items'         => array(),
		);

		foreach ($normalized as $file)
		{
			$result = $this->process_single_zip($file, $month_dir, $account_id);
			$results['registrations'][] = $result['registration'];
			$results['tabs'][] = $result['tab'];
			$results['items'] = array_merge($results['items'], $result['items']);
		}

		return $results;
	}

	public function format_product_registration_tab($registration, $saved_items)
	{
		return $this->build_tab_data($registration, $saved_items);
	}

	protected function validate_no_duplicate_registrations($files)
	{
		$this->CI->load->model('product_registration_model');
		$seen = array();

		foreach ($files as $file)
		{
			$key = $file['name'];

			if (isset($seen[$key]))
			{
				throw new RuntimeException(app_line('upload_duplicate_file', $file['name']));
			}

			$seen[$key] = TRUE;

			if ($this->CI->product_registration_model->exists_by_file_and_procedure($file['name'], $file['procedure_number']))
			{
				throw new RuntimeException(app_line('upload_already_exists', $file['procedure_number'], $file['name']));
			}
		}
	}

	protected function process_single_zip($file, $month_dir, $account_id)
	{
		$original_name = safe_upload_basename($file['name']);
		$parsed = array(
			'procedure_number'  => $file['procedure_number'],
			'organization_name' => ! empty($file['organization_name'])
				? $file['organization_name']
				: $this->parse_organization_name($original_name),
		);
		$folder_name = safe_path_segment($parsed['procedure_number'].'_'.$parsed['organization_name']);
		$registration_dir = $month_dir.$folder_name.DIRECTORY_SEPARATOR;
		$this->ensure_directory($registration_dir);

		$zip_path = $registration_dir.$original_name;

		if ( ! move_uploaded_file($file['tmp_name'], $zip_path))
		{
			throw new RuntimeException(app_line('upload_failed_store', $original_name));
		}

		$extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

		if ($extension === 'zip')
		{
			$this->extract_zip($zip_path, $registration_dir);
			$xls_path = $this->find_spreadsheet($registration_dir);
		}
		elseif (in_array($extension, array('xls', 'xlsx'), TRUE))
		{
			$xls_path = $zip_path;
		}
		else
		{
			throw new RuntimeException(app_line('upload_unsupported_file', $original_name));
		}

		if ( ! $xls_path)
		{
			throw new RuntimeException(app_line('upload_no_spreadsheet', $original_name));
		}

		$sheet = $this->parse_spreadsheet($xls_path);
		$headers = $sheet['headers'];
		$products = $sheet['rows'];
		$images = $this->collect_images($registration_dir);
		$now = date('Y-m-d H:i:s');
		$relative_storage = 'storage/'.date('Y-m').'/'.$folder_name.'/';

		$this->CI->load->model('product_registration_model');
		$this->CI->load->model('product_registration_item_model');

		$product_registration_id = $this->CI->product_registration_model->insert(array(
			'file_name'         => $original_name,
			'procedure_number'  => $parsed['procedure_number'],
			'organization_name' => $parsed['organization_name'],
			'account_id'        => (int) $account_id,
			'status'            => 'uploaded',
			'total_products'    => count($products),
			'approved'          => 0,
			'rejected'          => 0,
			'storage_path'      => $relative_storage,
		));

		if ( ! $product_registration_id)
		{
			throw new RuntimeException(app_line('upload_failed_save_product', $original_name));
		}

		$db_items = array();

		foreach ($products as $product)
		{
			$matched_images = $this->match_product_images($product['product_procedure_number'], $images);
			$image_paths = array();
			$image_urls = array();

			foreach ($matched_images as $image_path)
			{
				$relative_image = $this->relative_public_path($image_path);
				$image_paths[] = $relative_image;
				$image_urls[] = base_url($this->encode_public_path($relative_image));
			}

			$info = array(
				'procedure_number'  => $parsed['procedure_number'],
				'organization_name' => $parsed['organization_name'],
				'zip_file'          => $original_name,
				'columns'           => $headers,
				'cells'             => $product['cells'],
				'images'            => $image_paths,
				'image_urls'        => $image_urls,
				'has_image'         => ! empty($matched_images),
			);

			$db_items[] = array(
				'product_registration_id'    => $product_registration_id,
				'product_procedure_number' => $product['product_procedure_number'],
				'name'                     => $product['name'],
				'info'                     => json_encode($info),
				'status'                   => 'pending',
				'message'                  => NULL,
				'barcode'                  => NULL,
				'created_at'               => $now,
			);
		}

		$this->CI->product_registration_item_model->insert_batch($db_items);
		$registration = $this->CI->product_registration_model->get($product_registration_id);
		$saved_items = $this->CI->product_registration_item_model->get_by_product_registration($product_registration_id);

		return array(
			'registration' => $registration,
			'tab'          => $this->build_tab_data($registration, $saved_items, $headers),
			'items'        => $this->build_response_items($saved_items, $parsed, $original_name),
		);
	}

	protected function normalize_uploaded_files($files)
	{
		$normalized = array();

		if (is_array($files['name']))
		{
			$count = count($files['name']);

			for ($i = 0; $i < $count; $i++)
			{
				if ((int) $files['error'][$i] !== UPLOAD_ERR_OK || empty($files['name'][$i]))
				{
					continue;
				}

				$normalized[] = array(
					'name'     => $files['name'][$i],
					'tmp_name' => $files['tmp_name'][$i],
					'error'    => $files['error'][$i],
				);
			}
		}
		elseif ((int) $files['error'] === UPLOAD_ERR_OK && ! empty($files['name']))
		{
			$normalized[] = $files;
		}

		return $normalized;
	}

	protected function filter_product_uploads($files)
	{
		$allowed = array();

		foreach ($files as $file)
		{
			$extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

			if (in_array($extension, array('zip', 'xls', 'xlsx'), TRUE))
			{
				$allowed[] = $file;
			}
		}

		return $allowed;
	}

	protected function assign_procedure_numbers(&$files)
	{
		$timestamp = date('YmdHis');
		$unnumbered = 0;

		foreach ($files as $file)
		{
			if ($this->filename_process_parts($file['name']) === NULL)
			{
				$unnumbered++;
			}
		}

		$single = $unnumbered === 1;
		$generated = 0;

		foreach ($files as &$file)
		{
			$parts = $this->filename_process_parts($file['name']);

			if ($parts !== NULL)
			{
				$file['procedure_number'] = $parts['procedure_number'];
				$file['organization_name'] = $parts['organization_name'];
				continue;
			}

			$generated++;
			$file['procedure_number'] = $single
				? $timestamp
				: $timestamp.str_pad((string) $generated, 3, '0', STR_PAD_LEFT);
			$file['organization_name'] = trim(pathinfo($file['name'], PATHINFO_FILENAME));
		}

		unset($file);
	}

	protected function filename_process_parts($filename)
	{
		$basename = pathinfo($filename, PATHINFO_FILENAME);

		if (preg_match('/^(\d+)_(.+)$/u', $basename, $matches))
		{
			$organization_name = trim($matches[2]);

			if ($organization_name !== '')
			{
				return array(
					'procedure_number'  => $matches[1],
					'organization_name' => $organization_name,
				);
			}
		}

		return NULL;
	}

	protected function parse_organization_name($filename)
	{
		$parts = $this->filename_process_parts($filename);

		if ($parts !== NULL)
		{
			return $parts['organization_name'];
		}

		return trim(pathinfo($filename, PATHINFO_FILENAME));
	}

	protected function extract_zip($zip_path, $destination)
	{
		if ( ! class_exists('ZipArchive'))
		{
			throw new RuntimeException(app_line('upload_zip_extension'));
		}

		$zip = new ZipArchive();

		if ($zip->open($zip_path) !== TRUE)
		{
			throw new RuntimeException(app_line('upload_zip_open'));
		}

		if ( ! zip_entries_are_safe($zip))
		{
			$zip->close();
			throw new RuntimeException(app_line('upload_zip_extract'));
		}

		if ( ! $zip->extractTo($destination))
		{
			$zip->close();
			throw new RuntimeException(app_line('upload_zip_extract'));
		}

		$zip->close();
	}

	protected function find_spreadsheet($directory)
	{
		$iterator = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS)
		);

		foreach ($iterator as $file)
		{
			if ( ! $file->isFile())
			{
				continue;
			}

			$extension = strtolower($file->getExtension());

			if (in_array($extension, array('xls', 'xlsx', 'csv'), TRUE))
			{
				return $file->getPathname();
			}
		}

		return NULL;
	}

	protected function parse_spreadsheet($file_path)
	{
		if ( ! class_exists(IOFactory::class))
		{
			throw new RuntimeException(app_line('upload_reader_missing'));
		}

		$this->CI->load->library('spreadsheet_value_binder');
		Cell::setValueBinder(new Spreadsheet_value_binder());

		$reader = IOFactory::createReaderForFile($file_path);
		$reader->setReadDataOnly(TRUE);
		$spreadsheet = $reader->load($file_path);
		$rows = $spreadsheet->getActiveSheet()->toArray(NULL, TRUE, TRUE, FALSE);

		if (empty($rows))
		{
			throw new RuntimeException(app_line('upload_no_rows'));
		}

		$column_count = 0;

		foreach ($rows as $row)
		{
			$column_count = max($column_count, count($row));
		}

		$headers = array();
		$start_index = 0;
		$first_cell = isset($rows[0][0]) ? trim((string) $rows[0][0]) : '';

		if ($first_cell !== '' && ! ctype_digit($first_cell))
		{
			$headers = $this->normalize_row_cells($rows[0], $column_count);
			$start_index = 1;
		}
		else
		{
			for ($i = 0; $i < $column_count; $i++)
			{
				$headers[] = $this->column_label($i);
			}
		}

		$products = array();
		$seen = array();
		$name_index = NULL;

		foreach ($headers as $header_index => $header)
		{
			$header_name = strtolower(trim(preg_replace('/\s+/', ' ', (string) $header)));

			if ($header_name === 'product name')
			{
				$name_index = (int) $header_index;
				break;
			}
		}

		for ($index = $start_index; $index < count($rows); $index++)
		{
			$cells = $this->normalize_row_cells($rows[$index], $column_count);

			if ($this->is_empty_row($cells))
			{
				continue;
			}

			$number = isset($cells[0]) ? trim((string) $cells[0]) : '';
			$name = ($name_index !== NULL && isset($cells[$name_index]))
				? trim((string) $cells[$name_index])
				: '';

			if ($number === '')
			{
				continue;
			}

			if ($name === '')
			{
				$name = $number;
			}

			$key = $number.'|'.implode('|', $cells);

			if (isset($seen[$key]))
			{
				continue;
			}

			$seen[$key] = TRUE;
			$products[] = array(
				'product_procedure_number' => $number,
				'name'                     => $name,
				'cells'                    => $cells,
			);
		}

		if (empty($products))
		{
			throw new RuntimeException(app_line('upload_no_product_rows'));
		}

		return array(
			'headers' => $headers,
			'rows'    => $products,
		);
	}

	protected function collect_images($directory)
	{
		$images = array();
		$allowed = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp');
		$iterator = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS)
		);

		foreach ($iterator as $file)
		{
			if ( ! $file->isFile())
			{
				continue;
			}

			$extension = strtolower($file->getExtension());

			if (in_array($extension, $allowed, TRUE))
			{
				$images[] = $file->getPathname();
			}
		}

		return $images;
	}

	protected function match_product_images($product_procedure_number, $images)
	{
		$number_key = $this->normalize_match_key($product_procedure_number);
		$matched = array();

		foreach ($images as $image_path)
		{
			$basename = pathinfo($image_path, PATHINFO_FILENAME);
			$key = $this->normalize_match_key($basename);

			if ($key === $number_key || strpos($key, $number_key.'_') === 0)
			{
				$matched[] = $image_path;
			}
		}

		return $matched;
	}

	protected function normalize_match_key($value)
	{
		$value = trim((string) $value);
		$value = preg_replace('/\s+/u', ' ', $value);
		$value = mb_strtolower($value, 'UTF-8');

		return str_replace(' ', '_', $value);
	}

	protected function ensure_directory($path)
	{
		if (is_dir($path))
		{
			return;
		}

		if ( ! mkdir($path, 0755, TRUE) && ! is_dir($path))
		{
			throw new RuntimeException(app_line('upload_storage_failed'));
		}
	}

	protected function encode_public_path($path)
	{
		$segments = explode('/', str_replace('\\', '/', (string) $path));

		return implode('/', array_map('rawurlencode', $segments));
	}

	protected function relative_public_path($absolute_path)
	{
		$relative = str_replace(FCPATH, '', $absolute_path);
		$relative = str_replace('\\', '/', $relative);

		return ltrim($relative, '/');
	}

	protected function build_response_items($saved_items, $parsed, $original_name)
	{
		$items = array();

		foreach ($saved_items as $item)
		{
			$info = json_decode($item['info'], TRUE);

			if ( ! is_array($info))
			{
				$info = array();
			}

			$items[] = array(
				'id'                         => (int) $item['id'],
				'product_registration_id'    => (int) $item['product_registration_id'],
				'product_procedure_number'   => $item['product_procedure_number'],
				'name'                       => $item['name'],
				'procedure_number'           => $parsed['procedure_number'],
				'organization_name'          => $parsed['organization_name'],
				'file_name'                  => $original_name,
				'columns'                    => $info['columns'] ?? array(),
				'cells'                      => $info['cells'] ?? array(),
				'has_image'                  => ! empty($info['has_image']),
				'image_urls'                 => $info['image_urls'] ?? array(),
				'info'                       => $info,
			);
		}

		return $items;
	}

	protected function build_tab_data($registration, $saved_items, $fallback_headers = array())
	{
		$columns = $fallback_headers;
		$rows = array();
		$factory_names = array();

		foreach ($saved_items as $item)
		{
			$info = json_decode($item['info'], TRUE);

			if ( ! is_array($info))
			{
				$info = array();
			}

			if (empty($columns) && ! empty($info['columns']))
			{
				$columns = $info['columns'];
			}

			$cells = $info['cells'] ?? array($item['product_procedure_number'], $item['name']);
			$factory_name = isset($cells[22]) ? trim((string) $cells[22]) : '';

			if ($factory_name !== '')
			{
				$factory_names[$factory_name] = $factory_name;
			}

			if (empty($columns))
			{
				$columns = array();

				for ($i = 0; $i < count($cells); $i++)
				{
					$columns[] = $this->column_label($i);
				}
			}

			$rows[] = array(
				'id'                       => (int) $item['id'],
				'product_procedure_number' => $item['product_procedure_number'],
				'cells'                    => $this->reorder_display_cells($this->normalize_row_cells($cells, count($columns))),
				'image_urls'               => $info['image_urls'] ?? array(),
				'has_image'                => ! empty($info['has_image']),
				'item_status'              => $item['status'] ?? 'pending',
				'message'                  => $item['message'] ?? '',
			);
		}

		$columns = $this->reorder_display_cells($columns);

		$factory_name_list = array_values($factory_names);
		$factory_name = $factory_name_list === array()
			? (string) ($registration['organization_name'] ?? '')
			: implode(', ', $factory_name_list);

		$tab = array(
			'product_registration_id' => (int) $registration['id'],
			'file_name'               => $registration['file_name'],
			'procedure_number'        => $registration['procedure_number'],
			'organization_name'       => $registration['organization_name'],
			'factory_name'            => $factory_name,
			'processor_name'          => $registration['processor_name'] ?? '',
			'status'                  => $registration['status'],
			'created_at'              => $registration['created_at'],
			'total_products'          => (int) $registration['total_products'],
			'columns'                 => $columns,
			'rows'                    => $rows,
		);

		$tab['available_barcodes'] = $this->calculate_available_barcodes(
			$registration['organization_name'],
			count($saved_items)
		);
		$this->CI->load->model('organization_model');
		$prefix_names = $factory_name_list;

		if (trim((string) ($registration['organization_name'] ?? '')) !== '')
		{
			$prefix_names[] = $registration['organization_name'];
		}

		$tab['factory_prefixes'] = $this->CI->organization_model->prefixes_by_name($prefix_names);
		$tab['unregistered_factories'] = $this->CI->organization_model->missing_names($factory_name_list);

		return $tab;
	}

	public function assign_factory_barcode($factory_name, $barcode_type, array $reserved_barcodes = array(), $gs1_ai = '')
	{
		$this->CI->load->helper('barcode');
		$this->CI->load->model('organization_model');
		$this->CI->load->model('product_model');

		$factory_name = trim((string) $factory_name);
		$organization = $factory_name === '' ? NULL : $this->CI->organization_model->get_by_name($factory_name);

		if ( ! $organization)
		{
			return array('error' => 'factory');
		}

		$prefix = $this->normalize_gs1_prefix($organization['gs1_prefix'] ?? '');

		if ($prefix === '')
		{
			return array('error' => 'prefix');
		}

		$used = array();
		$barcodes = $reserved_barcodes;

		foreach ($this->CI->product_model->get_barcodes_by_organization((int) $organization['id']) as $product)
		{
			$barcodes[] = $product['barcode_1d'];
		}

		$type_key = barcode_normalize_1d_type($barcode_type);
		$gs1_ai = trim((string) $gs1_ai);

		if ($type_key === 'gs1128' && $gs1_ai !== '')
		{
			if ($gs1_ai !== '8017' && $gs1_ai !== '8018')
			{
				return array('error' => 'ai');
			}

			return $this->assign_gsrn_barcode($prefix, $gs1_ai, $barcodes);
		}

		foreach ($barcodes as $barcode)
		{
			$item_reference = barcode_item_reference($barcode, $prefix);

			if ($item_reference !== NULL)
			{
				$used[$item_reference] = TRUE;
			}
		}

		$next_reference = barcode_next_item_reference($used);

		if ($next_reference === NULL)
		{
			return array('error' => 'full');
		}

		$body = $prefix.str_pad((string) $next_reference, 3, '0', STR_PAD_LEFT);
		$barcode = barcode_format_assigned(barcode_normalize_1d_type($barcode_type), $body);

		if ($barcode === NULL)
		{
			return array('error' => 'type');
		}

		return array(
			'error'   => NULL,
			'barcode' => $barcode,
			'body'    => $body,
		);
	}

	protected function assign_gsrn_barcode($prefix, $ai, array $barcodes)
	{
		$used = array();

		foreach ($barcodes as $barcode)
		{
			$service_number = barcode_gsrn_service_reference($barcode, $prefix);

			if ($service_number !== NULL)
			{
				$used[$service_number] = TRUE;
			}
		}

		$next = barcode_next_service_reference($used);

		if ($next === NULL)
		{
			return array('error' => 'full');
		}

		$barcode = barcode_format_gsrn($ai, $prefix, $next);

		if ($barcode === NULL)
		{
			return array('error' => 'type');
		}

		return array(
			'error'   => NULL,
			'barcode' => $barcode,
			'body'    => substr($barcode, strlen($ai) + 2, -1),
		);
	}

	public function company_prefix_for_factory($factory_name)
	{
		$this->CI->load->model('organization_model');

		$factory_name = trim((string) $factory_name);
		$organization = $factory_name === '' ? NULL : $this->CI->organization_model->get_by_name($factory_name);

		if ( ! $organization)
		{
			return '';
		}

		return $this->normalize_gs1_prefix($organization['gs1_prefix'] ?? '');
	}

	public function list_available_ean13($organization_name, array $reserved = array())
	{
		$this->CI->load->model('organization_model');
		$this->CI->load->model('product_model');

		$organization = $this->CI->organization_model->get_by_name(trim((string) $organization_name));

		if ( ! $organization || empty($organization['gs1_prefix']))
		{
			return array();
		}

		$prefix = $this->normalize_gs1_prefix($organization['gs1_prefix']);
		$used = $this->get_used_product_numbers((int) $organization['id'], $prefix);

		foreach ($reserved as $barcode)
		{
			$product_number = $this->extract_product_number_from_barcode($barcode, $prefix);

			if ($product_number !== NULL && $product_number >= 0 && $product_number <= 999)
			{
				$used[$product_number] = TRUE;
			}
		}

		$available = array();

		for ($product_number = 1; $product_number < 1000 && count($available) < 50; $product_number++)
		{
			if (isset($used[$product_number]))
			{
				continue;
			}

			$data_digits = $prefix.str_pad((string) $product_number, 3, '0', STR_PAD_LEFT);
			$available[] = $data_digits.$this->calculate_ean13_checksum($data_digits);
		}

		return $available;
	}

	protected function calculate_available_barcodes($organization_name, $count)
	{
		$count = (int) $count;

		if ($count <= 0)
		{
			return array();
		}

		$this->CI->load->model('organization_model');
		$this->CI->load->model('product_model');

		$organization = $this->CI->organization_model->get_by_name($organization_name);

		if ( ! $organization || empty($organization['gs1_prefix']))
		{
			return array();
		}

		$prefix = $this->normalize_gs1_prefix($organization['gs1_prefix']);
		$used = $this->get_used_product_numbers((int) $organization['id'], $prefix);
		$available = array();

		for ($product_number = 1; $product_number < 1000 && count($available) < $count; $product_number++)
		{
			if (isset($used[$product_number]))
			{
				continue;
			}

			$product_code = str_pad((string) $product_number, 3, '0', STR_PAD_LEFT);
			$data_digits = $prefix.$product_code;

			$available[] = array(
				'product_number' => $product_code,
				'barcode'        => $data_digits,
				'ean13'          => $data_digits.$this->calculate_ean13_checksum($data_digits),
			);
		}

		return $available;
	}

	protected function get_used_product_numbers($organization_id, $gs1_prefix)
	{
		$used = array();
		$products = $this->CI->product_model->get_barcodes_by_organization($organization_id);

		foreach ($products as $product)
		{
			$product_number = $this->extract_product_number_from_barcode($product['barcode_1d'], $gs1_prefix);

			if ($product_number !== NULL && $product_number >= 0 && $product_number <= 999)
			{
				$used[$product_number] = TRUE;
			}
		}

		return $used;
	}

	protected function extract_product_number_from_barcode($barcode, $gs1_prefix)
	{
		$digits = preg_replace('/\D/', '', (string) $barcode);
		$prefix = $this->normalize_gs1_prefix($gs1_prefix);

		if ($prefix === '' || strlen($digits) < 12 || strpos($digits, $prefix) !== 0)
		{
			return NULL;
		}

		if (strlen($digits) === 13)
		{
			$checksum = $this->calculate_ean13_checksum(substr($digits, 0, 12));

			if ($checksum === $digits[12])
			{
				return (int) substr($digits, 9, 3);
			}
		}

		$remainder = substr($digits, 9);

		if (strlen($remainder) === 3)
		{
			return (int) $remainder;
		}

		if (strlen($remainder) >= 4)
		{
			return (int) substr($remainder, 0, 4);
		}

		return NULL;
	}

	protected function normalize_gs1_prefix($gs1_prefix)
	{
		$digits = preg_replace('/\D/', '', (string) $gs1_prefix);

		if ($digits === '')
		{
			return '';
		}

		if (strlen($digits) > 9)
		{
			return substr($digits, 0, 9);
		}

		return str_pad($digits, 9, '0', STR_PAD_LEFT);
	}

	protected function calculate_ean13_checksum($twelve_digits)
	{
		$twelve_digits = preg_replace('/\D/', '', (string) $twelve_digits);
		$twelve_digits = str_pad(substr($twelve_digits, 0, 12), 12, '0', STR_PAD_LEFT);
		$sum = 0;

		for ($i = 0; $i < 12; $i++)
		{
			$digit = (int) $twelve_digits[$i];
			$sum += ($i % 2 === 0) ? $digit : $digit * 3;
		}

		return (string) ((10 - ($sum % 10)) % 10);
	}

	protected function reorder_display_cells($cells)
	{
		// Display the 4th column (index 3, the name) in the 3rd position (index 2).
		if ( ! is_array($cells) || count($cells) < 4)
		{
			return $cells;
		}

		$cells = array_values($cells);
		$moved = array_splice($cells, 3, 1);
		array_splice($cells, 2, 0, $moved);

		return $cells;
	}

	protected function normalize_row_cells($row, $column_count)
	{
		$cells = array();

		for ($i = 0; $i < $column_count; $i++)
		{
			$value = isset($row[$i]) ? $row[$i] : '';
			$cells[] = trim((string) $value);
		}

		return $cells;
	}

	protected function is_empty_row($cells)
	{
		foreach ($cells as $cell)
		{
			if ($cell !== '')
			{
				return FALSE;
			}
		}

		return TRUE;
	}

	protected function column_label($index)
	{
		$label = '';
		$index = (int) $index;

		do
		{
			$label = chr(65 + ($index % 26)).$label;
			$index = intdiv($index, 26) - 1;
		}
		while ($index >= 0);

		return $label;
	}
}
