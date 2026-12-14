<?php

namespace App\Controllers;

use Exception;
use RuntimeException;
use Throwable;
use ZipArchive;

#[\AllowDynamicProperties]
class Users extends \App\Core\BasicController {

	protected $entity = 'users';
	protected $entity_label = 'Users';
	protected $fields = array(
		array(
			'name'     => 'name',
			'label'    => 'Name',
			'type'     => 'text',
			'required' => TRUE,
			'rules'    => array('trim', 'max_length[255]'),
		),
		array(
			'name'     => 'description',
			'label'    => 'Description',
			'type'     => 'textarea',
			'required' => FALSE,
			'rules'    => array('trim'),
		),
	);

	protected $permission_view = 'users';
	protected $permission_edit = 'users';

	public function __construct()
	{
		parent::__construct();
		$this->load->model('user_model', 'model');
	}
}
