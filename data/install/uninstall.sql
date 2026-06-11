SET foreign_key_checks = 0;
DELETE FROM `setting` WHERE `id` LIKE 'crawlersoptimizer_%';
DELETE FROM `site_setting` WHERE `id` LIKE 'crawlersoptimizer_%';
DROP TABLE IF EXISTS `crawlers_optimizer_browse`;
DROP TABLE IF EXISTS `crawlers_optimizer_schema`;
SET foreign_key_checks = 1;
