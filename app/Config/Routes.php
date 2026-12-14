<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

$verbs = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS', 'HEAD'];

$routes->match($verbs, '/', 'Product_registration::index');

$aliases = [
    'procedure'        => 'Product_registration',
    'org_registration' => 'Organization_registration',
];

foreach ($aliases as $prefix => $controller) {
    $routes->match($verbs, $prefix, $controller.'::index');
    $routes->match($verbs, $prefix.'/(:segment)', $controller.'::$1');
    $routes->match($verbs, $prefix.'/(:segment)/(:segment)', $controller.'::$1/$2');
    $routes->match($verbs, $prefix.'/(:segment)/(:segment)/(:segment)', $controller.'::$1/$2/$3');
}

$routes->match($verbs, 'history/procedure', 'History::products');
$routes->match($verbs, 'history/procedure/(:segment)', 'History::products/$1');
$routes->match($verbs, 'history/procedure/(:segment)/(:segment)', 'History::products/$1/$2');
