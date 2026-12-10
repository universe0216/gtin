INSERT INTO `settings` (`key`, `description`, `settings`)
SELECT
	'prod_reg_doc_placeholder_mapper',
	'Product registration Word template. Field is the placeholder name without braces. Value is the products column. organization_name is the linked organization name.',
	'{"factory_name":"organization_name","product_name":"name","standard":"standard_number","date":"reg_date"}'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `key` = 'prod_reg_doc_placeholder_mapper');

INSERT INTO `settings` (`key`, `description`, `settings`)
SELECT
	'org_reg_doc_placeholder_mapper',
	'Organization registration Word template. Field is the placeholder name without braces. Value is the organizations column. Leave the column blank to clear that placeholder.',
	'{"factory_name":"name","product_name":"","standard":"","date":"reg_date"}'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `key` = 'org_reg_doc_placeholder_mapper');
