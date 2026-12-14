<?php
require_once APPPATH.'Models/Basic_model.php';

#[\AllowDynamicProperties]
class User_model extends Basic_model {

	protected $table = 'users';
}
