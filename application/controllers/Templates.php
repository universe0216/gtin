<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once CI3_APPPATH.'core/AuthenticatedController.php';

#[\AllowDynamicProperties]
class Templates extends AuthenticatedController {

	protected $max_bytes = 10485760;

	public function __construct()
	{
		parent::__construct();
		$this->load->helper('url');
		$this->auth->require_superadmin();
	}

	public function index()
	{
		$rows = array();

		foreach ($this->catalog() as $key => $spec)
		{
			$path = $this->template_path($spec['file']);
			$exists = is_file($path);
			$rows[] = array(
				'key'      => $key,
				'title'    => app_line($spec['title']),
				'hint'     => app_line($spec['hint']),
				'file'     => $spec['file'],
				'exists'   => $exists,
				'size'     => $exists ? $this->format_size(filesize($path)) : '',
				'modified' => $exists ? date('Y-m-d H:i', filemtime($path)) : '',
			);
		}

		$data = array(
			'title'      => app_line('title_templates'),
			'nav_active' => 'templates',
			'success'    => $this->session->flashdata('templates_success'),
			'error'      => $this->session->flashdata('templates_error'),
			'templates'  => $rows,
		);

		$data['content'] = $this->load->view('templates/index', $data, TRUE);
		$this->load->view('layouts/main', $data);
	}

	public function replace()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('templates');
		}

		$key = (string) $this->input->post('template');
		$catalog = $this->catalog();

		if ( ! isset($catalog[$key]))
		{
			$this->session->set_flashdata('templates_error', app_line('templates_unknown'));
			redirect('templates');
		}

		$upload = isset($_FILES['template_file']) ? $_FILES['template_file'] : NULL;
		$error = $this->upload_error($upload);

		if ($error !== NULL)
		{
			$this->session->set_flashdata('templates_error', $error);
			redirect('templates');
		}

		$incoming = tempnam(sys_get_temp_dir(), 'gtintpl');

		if ($incoming !== FALSE)
		{
			@unlink($incoming);
		}

		if ($incoming === FALSE || ! move_uploaded_file($upload['tmp_name'], $incoming))
		{
			if ($incoming !== FALSE)
			{
				@unlink($incoming);
			}

			$this->session->set_flashdata('templates_error', app_line('templates_upload_failed'));
			redirect('templates');
		}

		$error = $this->validate_template($incoming, $catalog[$key]);

		if ($error !== NULL)
		{
			@unlink($incoming);
			$this->session->set_flashdata('templates_error', $error);
			redirect('templates');
		}

		if ( ! $this->store_template($incoming, $this->template_path($catalog[$key]['file'])))
		{
			@unlink($incoming);
			$this->session->set_flashdata('templates_error', app_line('templates_save_failed'));
			redirect('templates');
		}

		@unlink($incoming);
		$this->session->set_flashdata('templates_success', app_line('templates_replaced'));
		redirect('templates');
	}

	public function download($key = NULL)
	{
		$catalog = $this->catalog();

		if ( ! isset($catalog[$key]))
		{
			show_404();
		}

		$path = $this->template_path($catalog[$key]['file']);

		if ( ! is_file($path))
		{
			$this->session->set_flashdata('templates_error', app_line('templates_not_found'));
			redirect('templates');
		}

		$binary = file_get_contents($path);

		if ($binary === FALSE)
		{
			$this->session->set_flashdata('templates_error', app_line('templates_not_found'));
			redirect('templates');
		}

		$filename = $catalog[$key]['file'];
		header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
		header('Content-Disposition: attachment; filename="'.$filename.'"');
		header('Content-Length: '.strlen($binary));
		header('Cache-Control: max-age=0');
		echo $binary;
		exit;
	}

	protected function catalog()
	{
		return array(
			'product' => array(
				'file'   => 'product_registration.doc',
				'title'  => 'templates_product',
				'hint'   => 'templates_hint_product',
				'images' => 2,
				'mapper' => 'prod_reg_doc_placeholder_mapper',
			),
			'organization' => array(
				'file'   => 'organization_registration.doc',
				'title'  => 'templates_organization',
				'hint'   => 'templates_hint_organization',
				'images' => 0,
				'mapper' => 'org_reg_doc_placeholder_mapper',
			),
		);
	}

	protected function template_path($file)
	{
		return CI3_APPPATH.'templates'.DIRECTORY_SEPARATOR.$file;
	}

	protected function upload_error($upload)
	{
		if ( ! is_array($upload) || ! isset($upload['error']))
		{
			return app_line('templates_no_file');
		}

		if ((int) $upload['error'] === UPLOAD_ERR_NO_FILE)
		{
			return app_line('templates_no_file');
		}

		if ((int) $upload['error'] === UPLOAD_ERR_INI_SIZE || (int) $upload['error'] === UPLOAD_ERR_FORM_SIZE)
		{
			return app_line('templates_too_large');
		}

		if ((int) $upload['error'] !== UPLOAD_ERR_OK || ! is_uploaded_file($upload['tmp_name']))
		{
			return app_line('templates_upload_failed');
		}

		if ((int) $upload['size'] > $this->max_bytes)
		{
			return app_line('templates_too_large');
		}

		$extension = strtolower(pathinfo((string) $upload['name'], PATHINFO_EXTENSION));

		if ($extension !== 'doc' && $extension !== 'docx')
		{
			return app_line('templates_invalid_type');
		}

		return NULL;
	}

	protected function validate_template($path, array $spec)
	{
		$zip = new ZipArchive();

		if ($zip->open($path) !== TRUE)
		{
			return app_line('templates_invalid_doc');
		}

		$names = $this->placeholder_names($spec['mapper'] ?? '');
		$text = '';
		$document = '';
		$relationships = '';

		for ($index = 0; $index < $zip->numFiles; $index++)
		{
			$name = str_replace('\\', '/', (string) $zip->getNameIndex($index));

			if ($name === 'word/document.xml')
			{
				$document = (string) $zip->getFromIndex($index);
				$text .= $this->plain_text($document, $names);
			}
			elseif ($name === 'word/_rels/document.xml.rels')
			{
				$relationships = (string) $zip->getFromIndex($index);
			}
			elseif (preg_match('#^word/(header\d+|footer\d+)\.xml$#', $name))
			{
				$text .= $this->plain_text((string) $zip->getFromIndex($index), $names);
			}
		}

		$zip->close();

		if ($document === '')
		{
			return app_line('templates_invalid_doc');
		}

		$missing = array();

		foreach ($names as $name)
		{
			if (strpos($text, '{'.$name.'}') === FALSE)
			{
				$missing[] = '{'.$name.'}';
			}
		}

		if ($missing)
		{
			return app_line('templates_missing_placeholders', implode(', ', $missing));
		}

		if ($spec['images'] > 0 && $this->image_count($document, $relationships) < $spec['images'])
		{
			return app_line('templates_missing_images');
		}

		return NULL;
	}

	protected function placeholder_names($setting_key)
	{
		$names = array();
		$this->load->model('settings_model');
		$mapper = $this->settings_model->get_json($setting_key, array());

		foreach ((array) $mapper as $placeholder => $column)
		{
			$placeholder = trim((string) $placeholder, " \t{}");

			if ($placeholder !== '' && preg_match('/^[A-Za-z0-9_]+$/', $placeholder))
			{
				$names[] = $placeholder;
			}
		}

		if ( ! $names)
		{
			$names = array('factory_name', 'product_name', 'standard', 'date');
		}

		return $names;
	}

	protected function plain_text($xml, array $names)
	{
		foreach ($names as $name)
		{
			$parts = array();

			foreach (str_split($name) as $char)
			{
				$parts[] = preg_quote($char, '/');
			}

			$gap = '(?:<[^>]*>|\s)*';
			$xml = preg_replace('/\{'.$gap.implode($gap, $parts).$gap.'\}/', '{'.$name.'}', $xml);
		}

		$text = preg_replace('/<[^>]+>/', '', $xml);

		return html_entity_decode((string) $text, ENT_QUOTES, 'UTF-8');
	}

	protected function image_count($document, $relationships)
	{
		$ids = array();

		if (preg_match_all('/<Relationship\b[^>]*>/', (string) $relationships, $tags))
		{
			foreach ($tags[0] as $tag)
			{
				if (strpos($tag, '/image') === FALSE || ! preg_match('/\bId="([^"]+)"/', $tag, $id))
				{
					continue;
				}

				$ids[$id[1]] = TRUE;
			}
		}

		$count = 0;

		if (preg_match_all('/\br:embed="([^"]+)"/', (string) $document, $embeds))
		{
			foreach ($embeds[1] as $id)
			{
				if (isset($ids[$id]))
				{
					$count++;
				}
			}
		}

		return $count;
	}

	protected function store_template($incoming, $target)
	{
		$dir = dirname($target);

		if ( ! is_dir($dir) || ! is_writable($dir))
		{
			return FALSE;
		}

		$stage = $target.'.new';
		$backup = $target.'.bak';

		if ( ! copy($incoming, $stage))
		{
			return FALSE;
		}

		@unlink($backup);

		if (is_file($target) && ! @rename($target, $backup))
		{
			@unlink($stage);
			return FALSE;
		}

		if ( ! @rename($stage, $target))
		{
			if (is_file($backup))
			{
				@rename($backup, $target);
			}

			@unlink($stage);
			return FALSE;
		}

		@unlink($backup);

		return is_file($target);
	}

	protected function format_size($bytes)
	{
		$bytes = (int) $bytes;

		if ($bytes < 1024)
		{
			return $bytes.' B';
		}

		if ($bytes < 1048576)
		{
			return round($bytes / 1024, 1).' KB';
		}

		return round($bytes / 1048576, 1).' MB';
	}
}
