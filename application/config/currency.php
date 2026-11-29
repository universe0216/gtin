<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| Currency options shared by organizations and products.
| value     = stored DB value (tinyint). 1 = domestic, 2 = foreign.
| label_key = language line key (english/chinese app_lang.php)
| css_class = optional row/cell class used in organization grids
|--------------------------------------------------------------------------
*/

$config['currency_options'] = array(
	array(
		'value'     => '1',
		'label_key' => 'currency_domestic',
		'css_class' => 'organization-currency-domestic',
	),
	array(
		'value'     => '2',
		'label_key' => 'currency_foreign',
		'css_class' => 'organization-currency-foreign',
	),
);
