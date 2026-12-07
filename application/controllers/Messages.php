<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once CI3_APPPATH.'core/AuthenticatedController.php';

#[\AllowDynamicProperties]
class Messages extends AuthenticatedController {

	public function __construct()
	{
		parent::__construct();
		$this->load->helper('url');
		$this->load->model('reject_message_model');
		$this->load->library('reject_message_condition');
	}

	public function index()
	{
		$this->auth->require_admin();

		$data = array(
			'title'        => app_line('title_messages'),
			'nav_active'   => 'messages',
			'page_scripts' => array('assets/js/messages.js'),
			'messages'     => $this->reject_message_model->get_all(),
		);

		$data['content'] = $this->load->view('messages/index', $data, TRUE);
		$this->load->view('layouts/main', $data);
	}

	public function save()
	{
		$this->auth->require_admin();

		if ($this->input->method(TRUE) !== 'POST')
		{
			return $this->json_response(array('success' => FALSE, 'message' => app_line('common_invalid_method')), 405);
		}

		$id = (int) $this->input->post('id');
		$content = trim((string) $this->input->post('content', FALSE));
		$condition = $this->input->post('condition', FALSE);

		if ($content === '')
		{
			return $this->json_response(array(
				'success' => FALSE,
				'message' => app_line('messages_content_required'),
			), 422);
		}

		if (function_exists('mb_strlen') ? mb_strlen($content) > 5000 : strlen($content) > 5000)
		{
			return $this->json_response(array(
				'success' => FALSE,
				'message' => app_line('messages_content_too_long'),
			), 422);
		}

		$error = $this->reject_message_condition->validate($condition);

		if ($error !== NULL)
		{
			return $this->json_response(array(
				'success' => FALSE,
				'message' => app_line('messages_condition_'.$error),
			), 422);
		}

		$payload = array(
			'content'   => $content,
			'condition' => $this->reject_message_condition->canonical($condition),
		);

		if ($id > 0)
		{
			if ( ! $this->reject_message_model->get($id))
			{
				return $this->json_response(array(
					'success' => FALSE,
					'message' => app_line('messages_not_found'),
				), 404);
			}

			if ( ! $this->reject_message_model->update($id, $payload))
			{
				return $this->json_response(array(
					'success' => FALSE,
					'message' => app_line('messages_save_failed'),
				), 500);
			}
		}
		else
		{
			$id = (int) $this->reject_message_model->insert($payload);

			if ($id < 1)
			{
				return $this->json_response(array(
					'success' => FALSE,
					'message' => app_line('messages_save_failed'),
				), 500);
			}
		}

		return $this->json_response(array(
			'success' => TRUE,
			'message' => app_line('messages_saved'),
			'data'    => $this->reject_message_model->get($id),
		));
	}

	public function delete($id = NULL)
	{
		$this->auth->require_admin();

		if ($this->input->method(TRUE) !== 'POST')
		{
			return $this->json_response(array('success' => FALSE, 'message' => app_line('common_invalid_method')), 405);
		}

		$id = (int) $id;

		if ( ! $this->reject_message_model->get($id))
		{
			return $this->json_response(array(
				'success' => FALSE,
				'message' => app_line('messages_not_found'),
			), 404);
		}

		if ( ! $this->reject_message_model->delete($id))
		{
			return $this->json_response(array(
				'success' => FALSE,
				'message' => app_line('messages_delete_failed'),
			), 500);
		}

		return $this->json_response(array(
			'success' => TRUE,
			'message' => app_line('messages_deleted'),
		));
	}

	public function available()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			return $this->json_response(array('success' => FALSE, 'message' => app_line('common_invalid_method')), 405);
		}

		$fields = $this->input->post('fields');

		if ( ! is_array($fields))
		{
			$fields = array();
		}

		$clean = array();

		foreach ($fields as $key => $value)
		{
			$key = trim((string) $key);

			if ($key === '')
			{
				continue;
			}

			$clean[$key] = trim((string) $value);
		}

		$available = array();

		foreach ($this->reject_message_model->get_all() as $row)
		{
			if ( ! $this->reject_message_condition->matches($row['condition'] ?? NULL, $clean))
			{
				continue;
			}

			$available[] = array(
				'id'      => (int) $row['id'],
				'content' => (string) $row['content'],
			);
		}

		return $this->json_response(array(
			'success' => TRUE,
			'data'    => $available,
		));
	}

	protected function json_response($payload, $status = 200)
	{
		return $this->output
			->set_content_type('application/json')
			->set_status_header($status)
			->set_output(json_encode($payload, JSON_UNESCAPED_UNICODE));
	}
}
