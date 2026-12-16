-- User lockout fields

INSERT IGNORE INTO `fields_meta_data` (`id`, `custom_module`, `name`) VALUES
('Usersuser_locked_out_c', 'Users', 'user_locked_out_c'),
('Usersuser_locked_out_time_c', 'Users', 'user_locked_out_time_c'),
('Usersuser_loginfailed_c', 'Users', 'user_loginfailed_c');

ALTER TABLE `users_cstm`
	ADD COLUMN IF NOT EXISTS `user_locked_out_c` TINYINT(1) DEFAULT 0 NULL,
	ADD COLUMN IF NOT EXISTS `user_locked_out_time_c` INT(11) DEFAULT NULL,
	ADD COLUMN IF NOT EXISTS `user_loginfailed_c` INT(11) DEFAULT 0 NULL;
