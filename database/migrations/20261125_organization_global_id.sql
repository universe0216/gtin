ALTER TABLE `organizations`
	ADD COLUMN `global_id` bigint NULL DEFAULT NULL AFTER `phone`;

ALTER TABLE `organization_archieve`
	ADD COLUMN `global_id` bigint NULL DEFAULT NULL AFTER `phone`;

ALTER TABLE `products_archieve`
	ADD COLUMN `global_id` bigint NULL DEFAULT NULL AFTER `processor_name`;

UPDATE `settings`
SET `settings` = JSON_SET(`settings`, '$.global_id', 'global_id')
WHERE `key` = 'orgn_export_mapper'
	AND JSON_VALID(`settings`);
