ALTER TABLE `products`
	ADD COLUMN `currency` TINYINT NULL DEFAULT NULL AFTER `price`;

ALTER TABLE `products_archieve`
	ADD COLUMN `currency` TINYINT NULL DEFAULT NULL AFTER `price`;

-- Previous organization values meant 1 = foreign and 2 = domestic.
-- Swap them once so stored rows keep the same label after the config
-- change to 1 = domestic and 2 = foreign.
UPDATE `organizations` AS o
	INNER JOIN (
		SELECT COUNT(*) AS pending
		FROM `settings`
		WHERE `key` = 'currency_value_swap_20261128'
	) AS marker ON marker.pending = 0
SET o.`currency` = CASE o.`currency`
	WHEN 1 THEN 2
	WHEN 2 THEN 1
	ELSE o.`currency`
END
WHERE o.`currency` IN (1, 2);

UPDATE `organization_archieve` AS o
	INNER JOIN (
		SELECT COUNT(*) AS pending
		FROM `settings`
		WHERE `key` = 'currency_value_swap_20261128'
	) AS marker ON marker.pending = 0
SET o.`currency` = CASE o.`currency`
	WHEN 1 THEN 2
	WHEN 2 THEN 1
	ELSE o.`currency`
END
WHERE o.`currency` IN (1, 2);

INSERT INTO `settings` (`key`, `description`, `settings`)
SELECT
	'currency_value_swap_20261128',
	'Organization currency values swapped so 1 is domestic and 2 is foreign.',
	'{}'
FROM DUAL
WHERE NOT EXISTS (
	SELECT 1 FROM `settings` WHERE `key` = 'currency_value_swap_20261128'
);
