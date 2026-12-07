<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once CI3_APPPATH.'core/BasicController.php';

#[\AllowDynamicProperties]
class Organizations extends BasicController {

	protected $entity = 'organizations';
	protected $entity_label = 'Organizations';
	protected $list_view = 'organizations/index';
	protected $list_scripts = array(
		'assets/js/entity_history.js',
		'assets/js/product_detail_modal.js',
		'assets/js/organizations.js',
		'assets/js/organization_detail.js',
	);
	protected $add_url_route = 'organization_registration';
	protected $list_search_placeholder = 'Search name, global ID, registration number, GS1 prefix, parent, phone...';
	protected $list_empty_message = 'No organizations found.';
	protected $list_empty_search_message = 'No organizations match your search.';
	protected $list_columns = array(
		array('key' => 'name', 'label' => 'Name', 'pinned' => TRUE),
		array('key' => 'global_id', 'label' => 'Global ID'),
		array('key' => 'reg_number', 'label' => 'Registration Number'),
		array('key' => 'gs1_prefix', 'label' => 'GS1 Prefix'),
		array('key' => 'parent_org', 'label' => 'Parent Organization'),
		array('key' => 'phone', 'label' => 'Phone'),
		array('key' => 'currency', 'label' => 'Currency'),
		array('key' => 'init_date', 'label' => 'Initial Date'),
		array('key' => 'reg_date', 'label' => 'Registration Date'),
		array('key' => 'expiry_date', 'label' => 'Expiry Date'),
	);
	protected $detail_info_fields = array(
		array('key' => 'id', 'label' => 'ID'),
		array('key' => 'name', 'label' => 'Name'),
		array('key' => 'global_id', 'label' => 'Global ID'),
		array('key' => 'reg_number', 'label' => 'Registration Number'),
		array('key' => 'parent_org', 'label' => 'Parent Organization'),
		array('key' => 'gs1_prefix', 'label' => 'GS1 Prefix'),
		array('key' => 'init_date', 'label' => 'Initial Date'),
		array('key' => 'reg_date', 'label' => 'Registration Date'),
		array('key' => 'expiry_date', 'label' => 'Expiry Date'),
		array('key' => 'address', 'label' => 'Address'),
		array('key' => 'phone', 'label' => 'Phone'),
		array('key' => 'c_code', 'label' => 'Country Code'),
		array('key' => 'currency', 'label' => 'Currency'),
		array('key' => 'description', 'label' => 'Description'),
		array('key' => 'created_at', 'label' => 'Created At'),
		array('key' => 'updated_at', 'label' => 'Updated At'),
		array('key' => 'location_id', 'label' => 'Location'),
	);
	protected $detail_product_columns = array(
		array('key' => 'name', 'label' => 'Name', 'pinned' => TRUE),
		array('key' => 'organization_name', 'label' => 'Organization'),
		array('key' => 'brand', 'label' => 'Brand'),
		array('key' => 'standard_number', 'label' => 'Standard Number'),
		array('key' => 'barcode_1d', 'label' => 'Barcode'),
		array('key' => 'barcode_1d_type', 'label' => 'Barcode Type'),
		array('key' => 'barcode_2d', 'label' => '2D Barcode'),
		array('key' => 'barcode_2d_type', 'label' => '2D Barcode Type'),
		array('key' => 'package_type', 'label' => 'Package Type'),
		array('key' => 'price', 'label' => 'Price'),
		array('key' => 'reg_date', 'label' => 'Registration Date'),
		array('key' => 'processor_name', 'label' => 'Processor'),
	);
	protected $fields = array(
		
		array(
			'name'     => 'reg_number',
			'label'    => 'Registration Number',
			'type'     => 'number',
			'required' => TRUE,
			'rules'    => array('trim', 'integer'),
		),
		array(
			'name'     => 'name',
			'label'    => 'Name',
			'type'     => 'text',
			'required' => TRUE,
			'rules'    => array('trim', 'max_length[255]'),
		),
		
		array(
			'name'     => 'gs1_prefix',
			'label'    => 'GS1 Prefix',
			'type'     => 'text',
			'required' => TRUE,
			'rules'    => array('trim', 'max_length[50]'),
		),
		array(
			'name'     => 'init_date',
			'label'    => 'Initial Date',
			'type'     => 'date',
			'required' => TRUE,
			'rules'    => array('trim'),
		),
		array(
			'name'     => 'reg_date',
			'label'    => 'Registration Date',
			'type'     => 'date',
			'required' => TRUE,
			'rules'    => array('trim'),
		),
		array(
			'name'     => 'expiry_date',
			'label'    => 'Expiry Date',
			'type'     => 'date',
			'required' => TRUE,
			'rules'    => array('trim'),
		),
		array(
			'name'     => 'parent_org',
			'label'    => 'Parent Organization',
			'type'     => 'text',
			'required' => FALSE,
			'rules'    => array('trim', 'max_length[255]'),
		),
		array(
			'name'     => 'address',
			'label'    => 'Address',
			'type'     => 'text',
			'required' => FALSE,
			'rules'    => array('trim'),
		),
		array(
			'name'     => 'phone',
			'label'    => 'Phone',
			'type'     => 'text',
			'required' => FALSE,
			'rules'    => array('trim', 'max_length[255]'),
		),
		array(
			'name'     => 'c_code',
			'label'    => 'Country Code',
			'type'     => 'text',
			'required' => FALSE,
			'rules'    => array('trim', 'max_length[50]'),
		),
		array(
			'name'     => 'currency',
			'label'    => 'Currency',
			'type'     => 'select',
			'required' => TRUE,
			'rules'    => array('trim'),
			'options'  => array(),
		),
		array(
			'name'     => 'description',
			'label'    => 'Description',
			'type'     => 'text',
			'required' => FALSE,
			'rules'    => array('trim'),
		),
		array(
			'name'     => 'location_id',
			'label'    => 'Location',
			'type'     => 'location',
			'required' => FALSE,
			'rules'    => array('trim', 'callback_valid_location'),
		),
	);

	protected $permission_view = 'organization.view';
	protected $permission_edit = 'organization.edit';

	public function __construct()
	{
		parent::__construct();
		$this->load->model('organization_model', 'model');
		$this->load->model('product_model');
		$this->load->model('location_model');

		foreach ($this->fields as &$field)
		{
			if (($field['name'] ?? '') === 'currency')
			{
				$field['options'] = currency_select_options(TRUE);
				$field['rules'] = array('trim', currency_in_list_rule());
			}
		}
		unset($field);
	}

	public function create()
	{
		$this->auth->require_permission($this->permission_edit);

		if ( ! $this->validate_fields())
		{
			return $this->json_response(array(
				'success' => FALSE,
				'message' => validation_errors(' ', ' '),
			), 422);
		}

		$global_id = trim((string) $this->input->post('global_id'));

		if ($global_id === '')
		{
			return $this->json_response(array(
				'success' => FALSE,
				'message' => app_line('org_global_id_required'),
			), 422);
		}

		if ( ! ctype_digit($global_id))
		{
			return $this->json_response(array(
				'success' => FALSE,
				'message' => app_line('org_global_id_invalid'),
			), 422);
		}

		if ($this->model->global_id_taken($global_id))
		{
			return $this->json_response(array(
				'success' => FALSE,
				'message' => app_line('org_global_id_taken'),
			), 422);
		}

		$data = $this->collect_field_values();
		$data['global_id'] = $global_id;
		$id = $this->model->insert($data);

		if ( ! $id)
		{
			return $this->json_response(array(
				'success' => FALSE,
				'message' => app_line('org_create_failed'),
			), 500);
		}

		return $this->json_response(array(
			'success' => TRUE,
			'message' => app_line('org_created'),
			'data'    => $this->model->get($id),
		));
	}

	public function valid_location($value)
	{
		if ($value === '' || $value === NULL || $value === FALSE)
		{
			return TRUE;
		}

		if ($this->location_model->get($value))
		{
			return TRUE;
		}

		$this->form_validation->set_message('valid_location', app_line('location_invalid'));

		return FALSE;
	}

	public function detail($id = NULL)
	{
		if ( ! $this->input->is_ajax_request())
		{
			show_404();
		}

		$this->auth->require_permission($this->permission_view);

		$record = $this->model->get($id);

		if ( ! $record)
		{
			return $this->json_response(array(
				'success' => FALSE,
				'message' => app_line('org_not_found'),
			), 404);
		}

		return $this->json_response(array(
			'success' => TRUE,
			'data'    => $record,
			'fields'  => $this->detail_info_fields,
		));
	}

	public function download($id = NULL)
	{
		$this->auth->require_permission($this->permission_view);
		$organization = $this->model->get($id);

		if ( ! $organization)
		{
			return $this->json_response(array(
				'success' => FALSE,
				'message' => app_line('org_not_found'),
			), 404);
		}

		$this->load->library('organization_publication_export');

		try
		{
			$archive = $this->organization_publication_export->build_download($organization);
		}
		catch (Exception $exception)
		{
			return $this->json_response(array(
				'success' => FALSE,
				'message' => app_line('org_download_failed'),
			), 500);
		}

		$this->load->helper('download');
		force_download($archive['filename'], $archive['binary']);
	}

	public function history($id = NULL)
	{
		if ( ! $this->input->is_ajax_request())
		{
			show_404();
		}

		$this->auth->require_permission($this->permission_view);

		$record = $this->model->get($id);

		if ( ! $record)
		{
			return $this->json_response(array(
				'success' => FALSE,
				'message' => app_line('org_not_found'),
			), 404);
		}

		$entity_id = ! empty($record['origin_id'])
			? (int) $record['origin_id']
			: (int) $record['id'];

		$this->load->library('data_logger');
		$rows = $this->data_logger->history_for(Data_logger::ENTITY_ORGANIZATION, $entity_id);

		return $this->json_response(array(
			'success' => TRUE,
			'data'    => $this->enrich_organization_history($rows),
		));
	}

	protected function enrich_organization_history(array $rows)
	{
		foreach ($rows as &$row)
		{
			if (empty($row['changes']) || ! is_array($row['changes']))
			{
				continue;
			}

			foreach ($row['changes'] as &$change)
			{
				$field = (string) ($change['field'] ?? '');

				if ($field === 'currency')
				{
					$change['from'] = $this->currency_history_label($change['from'] ?? NULL);
					$change['to'] = $this->currency_history_label($change['to'] ?? NULL);
				}
				elseif ($field === 'location_id')
				{
					$change['from'] = $this->location_history_label($change['from'] ?? NULL);
					$change['to'] = $this->location_history_label($change['to'] ?? NULL);
				}
			}
			unset($change);
		}
		unset($row);

		return $rows;
	}

	protected function currency_history_label($value)
	{
		if ($value === NULL || $value === '')
		{
			return NULL;
		}

		$label = currency_label($value);

		return $label !== '' ? $label : (string) $value;
	}

	protected function location_history_label($value)
	{
		if ($value === NULL || $value === '')
		{
			return NULL;
		}

		$path = $this->location_model->path_name($value);

		return $path !== '' ? $path : (string) $value;
	}

	public function products($id = NULL)
	{
		if ( ! $this->input->is_ajax_request())
		{
			show_404();
		}

		$this->auth->require_permission($this->permission_view);

		$record = $this->model->get($id);

		if ( ! $record)
		{
			return $this->json_response(array(
				'success' => FALSE,
				'message' => app_line('org_not_found'),
			), 404);
		}

		$params = $this->list_query_params();
		$filters = $this->organization_product_filters($params);
		$sort = $this->resolve_product_sort_for_columns($this->detail_product_columns);
		$total = $this->product_model->count_by_organization($id, $params['search'], '', $filters);
		$offset = ($params['page'] - 1) * $params['per_page'];
		$records = $this->product_model->get_paginated_by_organization(
			$id,
			$params['per_page'],
			$offset,
			$params['search'],
			$sort,
			'',
			$filters
		);
		$meta = $this->build_paginated_meta(
			$total,
			$params['page'],
			$params['per_page'],
			count($records),
			$params['search']
		);

		return $this->json_response(array_merge(array(
			'success'  => TRUE,
			'data'     => $records,
			'columns'  => $this->localize_labeled($this->detail_product_columns),
			'sort'     => $sort['key'] ?? '',
			'sort_dir' => $sort['direction'] ?? '',
		), $meta));
	}

	public function delete_preview($id = NULL)
	{
		if ( ! $this->input->is_ajax_request())
		{
			show_404();
		}

		$this->auth->require_permission($this->permission_edit);
		$record = $this->model->get($id);

		if ( ! $record)
		{
			return $this->json_response(array(
				'success' => FALSE,
				'message' => app_line('org_not_found'),
			), 404);
		}

		return $this->json_response(array(
			'success' => TRUE,
			'data'    => array(
				'id'            => (int) $record['id'],
				'name'          => $record['name'],
				'product_count' => $this->product_model->count_by_organization($record['id']),
			),
		));
	}

	public function delete($id = NULL)
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			return $this->json_response(array('success' => FALSE, 'message' => app_line('common_invalid_method')), 405);
		}

		$this->auth->require_permission($this->permission_edit);
		$this->load->library('catalog_archieve');
		$result = $this->catalog_archieve->archive_organization($id);

		if (empty($result['ok']))
		{
			$status = ($result['code'] ?? '') === 'not_found' ? 404 : 500;

			return $this->json_response(array(
				'success' => FALSE,
				'message' => $status === 404 ? app_line('org_not_found') : app_line('org_delete_failed'),
			), $status);
		}

		return $this->json_response(array(
			'success' => TRUE,
			'message' => app_line('org_deleted'),
			'data'    => array(
				'product_count' => (int) ($result['product_count'] ?? 0),
			),
		));
	}

	protected function organization_product_filters(array $params)
	{
		$params['column_filters'] = $this->product_column_filter_params();

		return $this->list_filters_from_params($params);
	}

	protected function product_column_filter_params()
	{
		$map = $this->product_model->get_filterable_columns();
		$raw = $this->input->get('filter');
		$filters = array();

		if ( ! is_array($raw) || empty($map))
		{
			return $filters;
		}

		foreach ($raw as $key => $value)
		{
			$key = trim((string) $key);
			$value = trim((string) $value);

			if ($key === '' || $value === '' || ! isset($map[$key]))
			{
				continue;
			}

			if (mb_strlen($value) > 255)
			{
				$value = mb_substr($value, 0, 255);
			}

			$filters[$key] = $value;
		}

		return $filters;
	}

	protected function list_query_params()
	{
		$params = parent::list_query_params();
		$params['location_ids'] = $this->location_filter_ids();
		$params['expiry_status'] = $this->expiry_status_param();

		return $params;
	}

	protected function list_filters_from_params(array $params)
	{
		$filters = parent::list_filters_from_params($params);

		if ( ! empty($params['expiry_status']))
		{
			$filters['expiry_status'] = $params['expiry_status'];
		}

		return $filters;
	}

	protected function expiry_status_param()
	{
		$status = trim((string) $this->input->get('expiry_status'));
		$allowed = array('expired', 'expiring_1_month', 'expiring_2_months');

		if ( ! in_array($status, $allowed, TRUE))
		{
			return '';
		}

		return $status;
	}

	protected function location_filter_ids()
	{
		return $this->location_model->filter_ids($this->input->get('location_id'));
	}

	protected function export_value($field, array $record)
	{
		if ($field === 'location_id')
		{
			return $this->location_model->path_name($record['location_id'] ?? 0);
		}

		if ($field === 'currency')
		{
			return currency_label($record['currency'] ?? '');
		}

		return parent::export_value($field, $record);
	}

	protected function get_add_label()
	{
		return app_line('add_organizations');
	}

	protected function get_detail_modal_partial()
	{
		return 'organizations/detail_modal';
	}

	protected function get_detail_config()
	{
		return array(
			'enabled'         => TRUE,
			'detailUrl'       => site_url('organizations/detail'),
			'downloadUrl'     => site_url($this->entity.'/download'),
			'historyUrl'      => site_url('organizations/history'),
			'productsUrl'     => site_url('organizations/products'),
			'updateUrl'       => site_url('organizations/update'),
			'canEdit'         => $this->auth->can($this->permission_edit),
			'infoFields'      => $this->localize_labeled($this->detail_info_fields),
			'editableFields'  => $this->localize_labeled(array_merge(
				array($this->global_id_field(FALSE)),
				$this->fields
			)),
			'createFields'    => $this->localize_labeled(array_merge(
				array($this->global_id_field(TRUE)),
				$this->fields
			)),
			'locationNodes'   => $this->location_nodes(),
			'readOnlyFields'  => $this->localize_labeled(array(
				array('key' => 'id', 'label' => 'ID'),
				array('key' => 'created_at', 'label' => 'Created At'),
				array('key' => 'updated_at', 'label' => 'Updated At'),
			)),
			'productColumns'    => $this->localize_labeled($this->detail_product_columns),
			'productDeleteUrl'  => site_url('products/delete'),
			'canDeleteProduct'  => $this->auth->can('product.edit'),
			'productDetail'     => $this->get_product_detail_config(),
			'deleteUrl'         => site_url('organizations/delete'),
			'deletePreviewUrl'  => site_url('organizations/delete_preview'),
			'canDelete'         => $this->auth->can($this->permission_edit),
			'rowAction'         => array(
				'type'    => 'delete',
				'url'     => site_url('organizations/delete'),
				'enabled' => $this->auth->can($this->permission_edit),
			),
			'perPage'           => $this->list_per_page,
			'perPageOptions'    => $this->list_per_page_options,
		);
	}

	protected function get_product_detail_config()
	{
		$this->load->model('category_model');

		return array(
			'enabled'       => TRUE,
			'detailUrl'     => site_url('products/detail'),
			'historyUrl'    => site_url('products/history'),
			'downloadUrl'   => site_url('products/download'),
			'updateUrl'     => site_url('products/update'),
			'canEdit'       => $this->auth->can('product.edit'),
			'deleteUrl'     => site_url('products/delete'),
			'canDelete'     => $this->auth->can('product.edit'),
			'categoryNodes' => $this->category_model->tree_nodes(3),
			'fields'        => $this->localize_labeled(array(
				array('name' => 'name', 'label' => 'Name', 'type' => 'text'),
				array('name' => 'brand', 'label' => 'Brand', 'type' => 'text'),
				array('name' => 'standard_number', 'label' => 'Standard Number', 'type' => 'text'),
				array('name' => 'category_id', 'label' => 'Category', 'type' => 'category'),
				array('name' => 'organization_name', 'label' => 'Organization', 'type' => 'text', 'readonly' => TRUE),
				array(
					'name'    => 'barcode_1d_type',
					'label'   => 'Barcode Type',
					'type'    => 'select',
					'options' => barcode_1d_type_options(),
				),
				array('name' => 'barcode_1d', 'label' => 'Barcode', 'type' => 'text'),
				array(
					'name'    => 'barcode_2d_type',
					'label'   => '2D Barcode Type',
					'type'    => 'select',
					'options' => barcode_2d_type_options(),
				),
				array('name' => 'barcode_2d', 'label' => '2D Barcode', 'type' => 'text'),
				array('name' => 'package_type', 'label' => 'Package Type', 'type' => 'text'),
				array('name' => 'price', 'label' => 'Price', 'type' => 'text'),
				array('name' => 'effective_period', 'label' => 'Effective Period', 'type' => 'text'),
				array('name' => 'reg_date', 'label' => 'Registration Date', 'type' => 'date'),
				array('name' => 'test_date', 'label' => 'Test Date', 'type' => 'date'),
				array('name' => 'test_status', 'label' => 'Test Status', 'type' => 'text'),
				array('name' => 'processor_name', 'label' => 'Processor', 'type' => 'text'),
				array('name' => 'c_code', 'label' => 'Country Code', 'type' => 'text'),
				array('name' => 'global_id', 'label' => 'Global ID', 'type' => 'text'),
				array('name' => 'effect', 'label' => 'Effect', 'type' => 'textarea'),
				array('name' => 'usage', 'label' => 'Usage', 'type' => 'textarea'),
				array('name' => 'description', 'label' => 'Description', 'type' => 'textarea'),
			)),
			'rowAction'   => array(
				'type'    => 'delete',
				'url'     => site_url('products/delete'),
				'enabled' => $this->auth->can('product.edit'),
			),
		);
	}

	protected function location_nodes()
	{
		return $this->location_model->tree_nodes();
	}

	protected function global_id_field($editable)
	{
		return array(
			'name'     => 'global_id',
			'label'    => 'Global ID',
			'type'     => 'text',
			'required' => (bool) $editable,
			'readonly' => ! $editable,
		);
	}
}
