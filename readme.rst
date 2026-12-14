PHP 8.2 or newer, CodeIgniter 4.7.

## run the server
php -S 127.0.0.1:8002 router.php

## admin
username: admin
password: 123456

CodeIgniter needs the intl and mbstring extensions. Spreadsheet import
needs zip, and barcode images need gd. In php.ini, uncomment
``extension=intl``, ``extension=zip``, and ``extension=gd``.