<?php

namespace App\Controllers;

use Exception;
use RuntimeException;
use Throwable;
use ZipArchive;

#[\AllowDynamicProperties]
class Admin extends \App\Core\AuthenticatedController {

	public function __construct()
	{
		parent::__construct();
		$this->load->helper(array('url', 'form'));
		$this->load->library('form_validation');
		$this->load->model('account_model');
		$this->config->load('permissions', TRUE);
		$this->auth->require_admin();
	}

	public function index()
	{
		$this->render('admin/index', array(
			'title'              => app_line('title_user_management'),
			'nav_active'         => 'admin',
			'accounts'           => $this->account_model->get_all(),
			'permission_groups'  => $this->config->item('permission_groups', 'permissions'),
			'current_user_id'    => $this->auth->user()['id'],
		));
	}

	public function get($id = NULL)
	{
		$account = $this->account_model->get($id);

		if ( ! $account)
		{
			return $this->json_response(array('success' => FALSE, 'message' => app_line('admin_user_not_found')), 404);
		}

		return $this->json_response(array('success' => TRUE, 'data' => $account));
	}

	public function create()
	{
		if ( ! $this->validate_account(TRUE))
		{
			return $this->json_response(array(
				'success' => FALSE,
				'message' => validation_errors(' ', ' '),
			), 422);
		}

		$data = $this->collect_account_data(TRUE);
		$permissions = $this->collect_permissions();

		if ( ! empty($data['is_superadmin']))
		{
			return $this->json_response(array(
				'success' => FALSE,
				'message' => app_line('admin_superadmin_forbidden'),
			), 403);
		}

		if ($this->account_model->username_exists($data['username']))
		{
			return $this->json_response(array('success' => FALSE, 'message' => app_line('admin_username_exists')), 422);
		}

		$id = $this->account_model->insert($data, $permissions);

		if ( ! $id)
		{
			return $this->json_response(array('success' => FALSE, 'message' => app_line('admin_create_failed')), 500);
		}

		return $this->json_response(array(
			'success' => TRUE,
			'message' => app_line('admin_created'),
			'data'    => $this->account_model->get($id),
		));
	}

	public function update($id = NULL)
	{
		$existing = $this->account_model->get($id);

		if ( ! $existing)
		{
			return $this->json_response(array('success' => FALSE, 'message' => app_line('admin_user_not_found')), 404);
		}

		if ( ! empty($existing['is_superadmin']) && ! $this->auth->is_superadmin())
		{
			return $this->json_response(array(
				'success' => FALSE,
				'message' => app_line('admin_superadmin_edit_forbidden'),
			), 403);
		}

		if ( ! $this->validate_account(FALSE))
		{
			return $this->json_response(array(
				'success' => FALSE,
				'message' => validation_errors(' ', ' '),
			), 422);
		}

		$data = $this->collect_account_data(FALSE);
		$permissions = $this->collect_permissions();

		if ( ! empty($data['is_superadmin']) && empty($existing['is_superadmin']))
		{
			return $this->json_response(array(
				'success' => FALSE,
				'message' => app_line('admin_superadmin_forbidden'),
			), 403);
		}

		// Never change superadmin flag through the accounts UI.
		unset($data['is_superadmin']);

		if ( ! empty($existing['is_superadmin']))
		{
			$data['is_admin'] = 1;
		}

		if ($this->account_model->username_exists($data['username'], $id))
		{
			return $this->json_response(array('success' => FALSE, 'message' => app_line('admin_username_exists')), 422);
		}

		if ( ! $this->account_model->update($id, $data, $permissions))
		{
			return $this->json_response(array('success' => FALSE, 'message' => app_line('admin_update_failed')), 500);
		}

		return $this->json_response(array(
			'success' => TRUE,
			'message' => app_line('admin_updated'),
			'data'    => $this->account_model->get($id),
		));
	}

	public function delete($id = NULL)
	{
		$current = $this->auth->user();

		if ((int) $id === (int) $current['id'])
		{
			return $this->json_response(array('success' => FALSE, 'message' => app_line('admin_delete_self')), 422);
		}

		$existing = $this->account_model->get($id);

		if ( ! $existing)
		{
			return $this->json_response(array('success' => FALSE, 'message' => app_line('admin_user_not_found')), 404);
		}

		if ( ! empty($existing['is_superadmin']))
		{
			return $this->json_response(array(
				'success' => FALSE,
				'message' => app_line('admin_superadmin_delete_forbidden'),
			), 403);
		}

		if ($this->account_model->count_delete_blockers($id) > 0)
		{
			return $this->json_response(array(
				'success' => FALSE,
				'message' => app_line('admin_delete_in_use'),
			), 422);
		}

		if ( ! $this->account_model->delete($id))
		{
			return $this->json_response(array('success' => FALSE, 'message' => app_line('admin_delete_failed')), 500);
		}

		return $this->json_response(array(
			'success' => TRUE,
			'message' => app_line('admin_deleted'),
		));
	}

	protected function render($view, $data = array())
	{
		$data['content'] = $this->load->view($view, $data, TRUE);
		$this->load->view('layouts/main', $data);
	}

	protected function json_response($payload, $status = 200)
	{
		return $this->response
			->setStatusCode((int) $status)
			->setContentType('application/json')
			->setBody(json_encode($payload));
	}

	protected function validate_account($is_create)
	{
		$this->form_validation->set_data($this->input->post());
		$this->form_validation->set_rules('username', app_line('field_username'), 'required|trim|min_length[3]|max_length[100]|alpha_dash');
		$this->form_validation->set_rules('full_name', app_line('field_full_name'), 'required|trim|max_length[255]');

		if ($is_create)
		{
			$this->form_validation->set_rules('password', app_line('field_password'), 'required|min_length[6]');
		}
		else
		{
			$password = $this->input->post('password');

			if ($password !== NULL && $password !== '')
			{
				$this->form_validation->set_rules('password', app_line('field_password'), 'min_length[6]');
			}
		}

		return $this->form_validation->run();
	}

	protected function collect_account_data($is_create)
	{
		$data = array(
			'username'        => $this->input->post('username'),
			'full_name'       => $this->input->post('full_name'),
			'is_admin'        => $this->posted_flag('is_admin'),
			'is_superadmin'   => 0,
			'is_active'       => $this->posted_flag('is_active'),
		);

		$password = $this->input->post('password');

		if ($is_create || ($password !== NULL && $password !== ''))
		{
			$data['password'] = password_hash($password, PASSWORD_DEFAULT);
		}

		return $data;
	}

	protected function collect_permissions()
	{
		if ($this->posted_flag('is_admin'))
		{
			return array();
		}

		$permissions = $this->input->post('permissions');

		return is_array($permissions) ? array_values($permissions) : array();
	}

	protected function posted_flag($field)
	{
		$value = $this->input->post($field);

		return $value === 1 || $value === TRUE || (string) $value === '1' ? 1 : 0;
	}
}
