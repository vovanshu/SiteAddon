SET foreign_key_checks = 0;
DELETE FROM `setting` WHERE `id` LIKE 'siteaddon_%';
DELETE FROM `site_setting` WHERE `id` LIKE 'siteaddon_%';
DROP TABLE IF EXISTS `site_addon_browse`;
DROP TABLE IF EXISTS `site_addon_schema`;
DROP TABLE IF EXISTS `site_addon_myroutes`;
SET foreign_key_checks = 1;
