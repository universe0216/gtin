<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once CI3_APPPATH.'models/Basic_model.php';

#[\AllowDynamicProperties]
class User_model extends Basic_model {

	protected $table = 'users';
}
