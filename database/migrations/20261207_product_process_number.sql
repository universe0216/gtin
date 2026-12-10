ALTER TABLE `products`
	CHANGE COLUMN `global_id` `process_number` bigint NULL DEFAULT NULL;

ALTER TABLE `products_archieve`
	CHANGE COLUMN `global_id` `process_number` bigint NULL DEFAULT NULL;

UPDATE `settings`
SET `settings` = REPLACE(`settings`, '"global_id"', '"process_number"')
WHERE `key` = 'proudct_export_mapper'
	AND `settings` LIKE '%"global_id"%';
