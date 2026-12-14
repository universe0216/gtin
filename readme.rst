PHP 8.2 or newer, CodeIgniter 4.7.

## run under XAMPP
Start Apache in the XAMPP control panel, then open http://localhost/gtin/

## admin
username: admin
password: 123456

CodeIgniter needs the intl and mbstring extensions. Spreadsheet import
needs zip, and barcode images need gd. In php.ini, uncomment
``extension=intl``, ``extension=zip``, and ``extension=gd``.