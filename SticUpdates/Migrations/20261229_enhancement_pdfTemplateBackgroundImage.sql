-- Adds the stic_pdf_background_image_c field (URL of the image applied as
-- background of every page of the PDFs generated from the PDF templates) as a
-- Studio style custom field: it is stored in the aos_pdf_templates_cstm table
-- (which does not exist in the base install for this module) and registered in
-- fields_meta_data so the bean joins and selects it.

-- Custom fields table (guarded, the base install does not create it for this module)
CREATE TABLE IF NOT EXISTS `aos_pdf_templates_cstm` (
  `id_c` char(36) NOT NULL,
  `deleted` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id_c`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Field column (guarded to keep the script idempotent)
SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aos_pdf_templates_cstm' AND COLUMN_NAME = 'stic_pdf_background_image_c');
SET @sql = IF(@column_exists = 0, 'ALTER TABLE `aos_pdf_templates_cstm` ADD COLUMN `stic_pdf_background_image_c` varchar(255) DEFAULT NULL NULL', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Field metadata registration (id matches the vardef 'id' key)
REPLACE INTO `fields_meta_data` (`id`, `custom_module`, `name`) VALUES
('AOS_PDF_Templatesstic_pdf_background_image_c', 'AOS_PDF_Templates', 'stic_pdf_background_image_c');
