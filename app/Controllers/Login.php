<?php

namespace App\Controllers;

use Exception;
use RuntimeException;
use Throwable;
use ZipArchive;

#[\AllowDynamicProperties]
class Login extends \App\Legacy\CI_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->helper(array('url', 'form'));
		$this->load->library(array('session', 'form_validation', 'auth'));
	}

	public function index()
	{
		if ($this->auth->is_logged_in())
		{
			redirect('product_registration');
		}

		$this->load->view('auth/login', array(
			'title'    => app_line('auth_login'),
			'redirect' => $this->input->get('redirect'),
			'error'    => $this->session->flashdata('login_error'),
		));
	}

	public function authenticate()
	{
		if ($this->auth->is_logged_in())
		{
			redirect('product_registration');
		}

		$this->form_validation->set_rules('username', app_line('field_username'), 'required|trim');
		$this->form_validation->set_rules('password', app_line('field_password'), 'required');

		if ( ! $this->form_validation->run())
		{
			$this->session->set_flashdata('login_error', validation_errors(' ', ' '));
			redirect('login?redirect='.urlencode((string) $this->input->post('redirect')));
		}

		$username = $this->input->post('username');
		$password = $this->input->post('password');
		$redirect = $this->input->post('redirect');

		if ( ! $this->auth->login($username, $password))
		{
			$this->session->set_flashdata('login_error', app_line('auth_invalid'));
			redirect('login?redirect='.urlencode((string) $redirect));
		}

		if ($redirect && preg_match('/^[a-zA-Z0-9_\/-]+$/', $redirect))
		{
			redirect($redirect);
		}

		redirect('product_registration');
	}

	public function logout()
	{
		$this->auth->logout();
		redirect('login');
	}
}
