-- Carewell Hospital Management System - Full Database Dump
-- Generated: 2026-12-01 17:08:13 (Asia/Dhaka)

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `hospitals`;
CREATE TABLE `hospitals` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `city` varchar(120) NOT NULL,
  `capacity` smallint(5) unsigned NOT NULL DEFAULT 24,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

INSERT INTO `hospitals` (`id`,`name`,`city`,`capacity`,`created_at`) VALUES ('1','Carewell Medical Center','Dhaka','24','2026-12-01 09:46:46');

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `hospital_id` int(10) unsigned NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` varchar(24) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `hospital_id` (`hospital_id`),
  CONSTRAINT `hms_users_ibfk_1` FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

INSERT INTO `users` (`id`,`hospital_id`,`name`,`email`,`password_hash`,`role`,`active`) VALUES ('1','1','Golam Rabbi','golam.rabbi@carewell.bd','$2y$10$foZvZbx0SiIByQYeuhB27eObVOHluwk5j6OCoAmxY3B1iCfkZT4qy','Super Admin','1');
INSERT INTO `users` (`id`,`hospital_id`,`name`,`email`,`password_hash`,`role`,`active`) VALUES ('2','1','Riyad Hasan','riyad@carewell.bd','$2y$10$BOQ7yK5UVaJNjUkO2we8memE0szrgjJYgcPhVNjXwPZpsulnZF4Fa','Patient','1');
INSERT INTO `users` (`id`,`hospital_id`,`name`,`email`,`password_hash`,`role`,`active`) VALUES ('3','1','Dr. Nasim Ahmed','dr.nasim@carewell.bd','$2y$10$BOQ7yK5UVaJNjUkO2we8memE0szrgjJYgcPhVNjXwPZpsulnZF4Fa','Doctor','1');
INSERT INTO `users` (`id`,`hospital_id`,`name`,`email`,`password_hash`,`role`,`active`) VALUES ('4','1','Tanvir Hossain','tanvir@carewell.bd','$2y$10$BOQ7yK5UVaJNjUkO2we8memE0szrgjJYgcPhVNjXwPZpsulnZF4Fa','Pharmacist','1');

DROP TABLE IF EXISTS `login_limits`;
CREATE TABLE `login_limits` (
  `bucket` char(64) NOT NULL,
  `failures` int(11) NOT NULL,
  `expires` bigint(20) NOT NULL,
  PRIMARY KEY (`bucket`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

DROP TABLE IF EXISTS `audit`;
CREATE TABLE `audit` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `hospital_id` int(10) unsigned NOT NULL,
  `actor` varchar(120) NOT NULL,
  `action` varchar(32) NOT NULL,
  `kind` varchar(32) NOT NULL,
  `record_id` int(10) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hospital_id` (`hospital_id`,`id`),
  CONSTRAINT `hms_audit_ibfk_1` FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

DROP TABLE IF EXISTS `patients`;
CREATE TABLE `patients` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `hospital_id` int(10) unsigned NOT NULL,
  `version` int(10) unsigned NOT NULL DEFAULT 1,
  `name` varchar(120) DEFAULT NULL,
  `phone` varchar(40) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `gender` varchar(20) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `blood` varchar(12) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hospital_id` (`hospital_id`,`id`),
  CONSTRAINT `hms_patients_ibfk_1` FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

INSERT INTO `patients` (`id`,`hospital_id`,`version`,`name`,`phone`,`dob`,`gender`,`address`,`blood`) VALUES ('1','1','1','Riyad Hasan','01700001000','1980-06-15','Male',NULL,'O+');
INSERT INTO `patients` (`id`,`hospital_id`,`version`,`name`,`phone`,`dob`,`gender`,`address`,`blood`) VALUES ('2','1','1','Mehedi Hasan','01700001001','1981-06-15','Male',NULL,'A+');
INSERT INTO `patients` (`id`,`hospital_id`,`version`,`name`,`phone`,`dob`,`gender`,`address`,`blood`) VALUES ('3','1','1','Nusrat Chowdhury','01700001002','1982-06-15','Female',NULL,'B+');
INSERT INTO `patients` (`id`,`hospital_id`,`version`,`name`,`phone`,`dob`,`gender`,`address`,`blood`) VALUES ('4','1','1','Shakib Al Mamun','01700001003','1983-06-15','Male',NULL,'O+');
INSERT INTO `patients` (`id`,`hospital_id`,`version`,`name`,`phone`,`dob`,`gender`,`address`,`blood`) VALUES ('5','1','1','Tasnim Akter','01700001004','1984-06-15','Female',NULL,'A+');
INSERT INTO `patients` (`id`,`hospital_id`,`version`,`name`,`phone`,`dob`,`gender`,`address`,`blood`) VALUES ('6','1','1','Ariful Islam','01700001005','1985-06-15','Male',NULL,'B+');
INSERT INTO `patients` (`id`,`hospital_id`,`version`,`name`,`phone`,`dob`,`gender`,`address`,`blood`) VALUES ('7','1','1','Sumaiya Rahman','01700001006','1986-06-15','Female',NULL,'O+');
INSERT INTO `patients` (`id`,`hospital_id`,`version`,`name`,`phone`,`dob`,`gender`,`address`,`blood`) VALUES ('8','1','1','Sajjad Hossain','01700001007','1987-06-15','Male',NULL,'A+');
INSERT INTO `patients` (`id`,`hospital_id`,`version`,`name`,`phone`,`dob`,`gender`,`address`,`blood`) VALUES ('9','1','1','Maliha Tabassum','01700001008','1988-06-15','Female',NULL,'B+');
INSERT INTO `patients` (`id`,`hospital_id`,`version`,`name`,`phone`,`dob`,`gender`,`address`,`blood`) VALUES ('10','1','1','Rakibul Islam','01700001009','1989-06-15','Male',NULL,'O+');
INSERT INTO `patients` (`id`,`hospital_id`,`version`,`name`,`phone`,`dob`,`gender`,`address`,`blood`) VALUES ('11','1','1','Jannatul Ferdous','01700001010','1990-06-15','Female',NULL,'A+');
INSERT INTO `patients` (`id`,`hospital_id`,`version`,`name`,`phone`,`dob`,`gender`,`address`,`blood`) VALUES ('12','1','1','Naimur Rahman','01700001011','1991-06-15','Male',NULL,'B+');

DROP TABLE IF EXISTS `doctors`;
CREATE TABLE `doctors` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `hospital_id` int(10) unsigned NOT NULL,
  `version` int(10) unsigned NOT NULL DEFAULT 1,
  `name` varchar(120) DEFAULT NULL,
  `department` varchar(64) DEFAULT NULL,
  `phone` varchar(40) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hospital_id` (`hospital_id`,`id`),
  CONSTRAINT `hms_doctors_ibfk_1` FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

INSERT INTO `doctors` (`id`,`hospital_id`,`version`,`name`,`department`,`phone`) VALUES ('1','1','1','Dr. Nasim Ahmed','General Medicine','01800002000');
INSERT INTO `doctors` (`id`,`hospital_id`,`version`,`name`,`department`,`phone`) VALUES ('2','1','1','Dr. Mahmudul Hasan','Cardiology','01800002001');
INSERT INTO `doctors` (`id`,`hospital_id`,`version`,`name`,`department`,`phone`) VALUES ('3','1','1','Dr. Nusrat Jahan','Orthopedics','01800002002');
INSERT INTO `doctors` (`id`,`hospital_id`,`version`,`name`,`department`,`phone`) VALUES ('4','1','1','Dr. Tariqul Islam','Pediatrics','01800002003');
INSERT INTO `doctors` (`id`,`hospital_id`,`version`,`name`,`department`,`phone`) VALUES ('5','1','1','Dr. Farhana Yasmin','Dermatology','01800002004');
INSERT INTO `doctors` (`id`,`hospital_id`,`version`,`name`,`department`,`phone`) VALUES ('6','1','1','Dr. Kamrul Islam','Neurology','01800002005');

DROP TABLE IF EXISTS `appointments`;
CREATE TABLE `appointments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `hospital_id` int(10) unsigned NOT NULL,
  `version` int(10) unsigned NOT NULL DEFAULT 1,
  `patient` int(10) unsigned DEFAULT NULL,
  `doctor` int(10) unsigned DEFAULT NULL,
  `date` date DEFAULT NULL,
  `time` time DEFAULT NULL,
  `type` varchar(32) DEFAULT NULL,
  `status` varchar(24) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hospital_id` (`hospital_id`,`id`),
  KEY `hospital_id_2` (`hospital_id`,`patient`),
  KEY `hospital_id_3` (`hospital_id`,`doctor`),
  CONSTRAINT `hms_appointments_ibfk_1` FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`id`),
  CONSTRAINT `hms_appointments_ibfk_2` FOREIGN KEY (`hospital_id`, `patient`) REFERENCES `patients` (`hospital_id`, `id`),
  CONSTRAINT `hms_appointments_ibfk_3` FOREIGN KEY (`hospital_id`, `doctor`) REFERENCES `doctors` (`hospital_id`, `id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

INSERT INTO `appointments` (`id`,`hospital_id`,`version`,`patient`,`doctor`,`date`,`time`,`type`,`status`,`notes`) VALUES ('1','1','1','1','1','2026-12-01','09:00:00','Consultation','Checked in',NULL);
INSERT INTO `appointments` (`id`,`hospital_id`,`version`,`patient`,`doctor`,`date`,`time`,`type`,`status`,`notes`) VALUES ('2','1','1','2','2','2026-12-01','09:30:00','Follow-up','In progress',NULL);
INSERT INTO `appointments` (`id`,`hospital_id`,`version`,`patient`,`doctor`,`date`,`time`,`type`,`status`,`notes`) VALUES ('3','1','1','3','3','2026-12-01','10:00:00','Check-up','Scheduled',NULL);
INSERT INTO `appointments` (`id`,`hospital_id`,`version`,`patient`,`doctor`,`date`,`time`,`type`,`status`,`notes`) VALUES ('4','1','1','4','4','2026-12-01','10:30:00','Consultation','Completed',NULL);
INSERT INTO `appointments` (`id`,`hospital_id`,`version`,`patient`,`doctor`,`date`,`time`,`type`,`status`,`notes`) VALUES ('5','1','1','5','5','2026-12-01','11:00:00','Follow-up','Scheduled',NULL);
INSERT INTO `appointments` (`id`,`hospital_id`,`version`,`patient`,`doctor`,`date`,`time`,`type`,`status`,`notes`) VALUES ('6','1','1','6','6','2026-12-01','11:30:00','Check-up','Scheduled',NULL);
INSERT INTO `appointments` (`id`,`hospital_id`,`version`,`patient`,`doctor`,`date`,`time`,`type`,`status`,`notes`) VALUES ('7','1','1','7','1','2026-12-01','12:00:00','Consultation','Scheduled',NULL);
INSERT INTO `appointments` (`id`,`hospital_id`,`version`,`patient`,`doctor`,`date`,`time`,`type`,`status`,`notes`) VALUES ('8','1','1','8','2','2026-12-01','14:00:00','Follow-up','Scheduled',NULL);

DROP TABLE IF EXISTS `admissions`;
CREATE TABLE `admissions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `hospital_id` int(10) unsigned NOT NULL,
  `version` int(10) unsigned NOT NULL DEFAULT 1,
  `patient` int(10) unsigned DEFAULT NULL,
  `doctor` int(10) unsigned DEFAULT NULL,
  `date` date DEFAULT NULL,
  `bed` varchar(20) DEFAULT NULL,
  `status` varchar(24) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hospital_id` (`hospital_id`,`id`),
  KEY `hospital_id_2` (`hospital_id`,`patient`),
  KEY `hospital_id_3` (`hospital_id`,`doctor`),
  CONSTRAINT `hms_admissions_ibfk_1` FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`id`),
  CONSTRAINT `hms_admissions_ibfk_2` FOREIGN KEY (`hospital_id`, `patient`) REFERENCES `patients` (`hospital_id`, `id`),
  CONSTRAINT `hms_admissions_ibfk_3` FOREIGN KEY (`hospital_id`, `doctor`) REFERENCES `doctors` (`hospital_id`, `id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

INSERT INTO `admissions` (`id`,`hospital_id`,`version`,`patient`,`doctor`,`date`,`bed`,`status`,`notes`) VALUES ('1','1','1','7','1','2026-12-01','Bed 01','Admitted',NULL);
INSERT INTO `admissions` (`id`,`hospital_id`,`version`,`patient`,`doctor`,`date`,`bed`,`status`,`notes`) VALUES ('2','1','1','8','2','2026-12-01','Bed 02','Admitted',NULL);
INSERT INTO `admissions` (`id`,`hospital_id`,`version`,`patient`,`doctor`,`date`,`bed`,`status`,`notes`) VALUES ('3','1','1','9','3','2026-12-01','Bed 03','Admitted',NULL);
INSERT INTO `admissions` (`id`,`hospital_id`,`version`,`patient`,`doctor`,`date`,`bed`,`status`,`notes`) VALUES ('4','1','1','10','4','2026-12-01','Bed 04','Admitted',NULL);
INSERT INTO `admissions` (`id`,`hospital_id`,`version`,`patient`,`doctor`,`date`,`bed`,`status`,`notes`) VALUES ('5','1','1','11','5','2026-12-01','Bed 05','Admitted',NULL);

DROP TABLE IF EXISTS `billing`;
CREATE TABLE `billing` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `hospital_id` int(10) unsigned NOT NULL,
  `version` int(10) unsigned NOT NULL DEFAULT 1,
  `patient` int(10) unsigned DEFAULT NULL,
  `date` date DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `amount` decimal(12,2) DEFAULT NULL,
  `status` varchar(24) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hospital_id` (`hospital_id`,`id`),
  KEY `hospital_id_2` (`hospital_id`,`patient`),
  CONSTRAINT `hms_billing_ibfk_1` FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`id`),
  CONSTRAINT `hms_billing_ibfk_2` FOREIGN KEY (`hospital_id`, `patient`) REFERENCES `patients` (`hospital_id`, `id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

INSERT INTO `billing` (`id`,`hospital_id`,`version`,`patient`,`date`,`description`,`amount`,`status`) VALUES ('1','1','1','1','2026-12-01','Outpatient consultation','1000.00','Paid');
INSERT INTO `billing` (`id`,`hospital_id`,`version`,`patient`,`date`,`description`,`amount`,`status`) VALUES ('2','1','1','2','2026-12-01','Outpatient consultation','1250.00','Paid');
INSERT INTO `billing` (`id`,`hospital_id`,`version`,`patient`,`date`,`description`,`amount`,`status`) VALUES ('3','1','1','3','2026-12-01','Outpatient consultation','1500.00','Paid');
INSERT INTO `billing` (`id`,`hospital_id`,`version`,`patient`,`date`,`description`,`amount`,`status`) VALUES ('4','1','1','4','2026-12-01','Outpatient consultation','1750.00','Paid');
INSERT INTO `billing` (`id`,`hospital_id`,`version`,`patient`,`date`,`description`,`amount`,`status`) VALUES ('5','1','1','5','2026-12-01','Outpatient consultation','2000.00','Paid');
INSERT INTO `billing` (`id`,`hospital_id`,`version`,`patient`,`date`,`description`,`amount`,`status`) VALUES ('6','1','1','6','2026-12-01','Outpatient consultation','2250.00','Unpaid');
INSERT INTO `billing` (`id`,`hospital_id`,`version`,`patient`,`date`,`description`,`amount`,`status`) VALUES ('7','1','1','7','2026-12-01','Outpatient consultation','2500.00','Unpaid');
INSERT INTO `billing` (`id`,`hospital_id`,`version`,`patient`,`date`,`description`,`amount`,`status`) VALUES ('8','1','1','8','2026-12-01','Outpatient consultation','2750.00','Unpaid');

DROP TABLE IF EXISTS `laboratory`;
CREATE TABLE `laboratory` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `hospital_id` int(10) unsigned NOT NULL,
  `version` int(10) unsigned NOT NULL DEFAULT 1,
  `patient` int(10) unsigned DEFAULT NULL,
  `doctor` int(10) unsigned DEFAULT NULL,
  `date` date DEFAULT NULL,
  `test` varchar(120) DEFAULT NULL,
  `status` varchar(24) DEFAULT NULL,
  `result` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hospital_id` (`hospital_id`,`id`),
  KEY `hospital_id_2` (`hospital_id`,`patient`),
  KEY `hospital_id_3` (`hospital_id`,`doctor`),
  CONSTRAINT `hms_laboratory_ibfk_1` FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`id`),
  CONSTRAINT `hms_laboratory_ibfk_2` FOREIGN KEY (`hospital_id`, `patient`) REFERENCES `patients` (`hospital_id`, `id`),
  CONSTRAINT `hms_laboratory_ibfk_3` FOREIGN KEY (`hospital_id`, `doctor`) REFERENCES `doctors` (`hospital_id`, `id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

INSERT INTO `laboratory` (`id`,`hospital_id`,`version`,`patient`,`doctor`,`date`,`test`,`status`,`result`) VALUES ('1','1','1','1','1','2026-12-01','Complete blood count','Processing',NULL);
INSERT INTO `laboratory` (`id`,`hospital_id`,`version`,`patient`,`doctor`,`date`,`test`,`status`,`result`) VALUES ('2','1','1','2','2','2026-12-01','Lipid profile','Requested',NULL);
INSERT INTO `laboratory` (`id`,`hospital_id`,`version`,`patient`,`doctor`,`date`,`test`,`status`,`result`) VALUES ('3','1','1','3','3','2026-12-01','Blood glucose','Requested',NULL);
INSERT INTO `laboratory` (`id`,`hospital_id`,`version`,`patient`,`doctor`,`date`,`test`,`status`,`result`) VALUES ('4','1','1','1','1','2026-12-01','Sample laboratory report','Completed','Demonstration report. No clinical measurements recorded.');

DROP TABLE IF EXISTS `pharmacy`;
CREATE TABLE `pharmacy` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `hospital_id` int(10) unsigned NOT NULL,
  `version` int(10) unsigned NOT NULL DEFAULT 1,
  `name` varchar(120) DEFAULT NULL,
  `unit` varchar(20) DEFAULT NULL,
  `quantity` int(10) unsigned DEFAULT NULL,
  `reorder` int(10) unsigned DEFAULT NULL,
  `price` decimal(12,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hospital_id` (`hospital_id`,`id`),
  CONSTRAINT `hms_pharmacy_ibfk_1` FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

INSERT INTO `pharmacy` (`id`,`hospital_id`,`version`,`name`,`unit`,`quantity`,`reorder`,`price`) VALUES ('1','1','1','Paracetamol','Tablets','180','20','10.00');
INSERT INTO `pharmacy` (`id`,`hospital_id`,`version`,`name`,`unit`,`quantity`,`reorder`,`price`) VALUES ('2','1','1','Saline','Bottles','12','20','10.00');
INSERT INTO `pharmacy` (`id`,`hospital_id`,`version`,`name`,`unit`,`quantity`,`reorder`,`price`) VALUES ('3','1','1','Vitamin C','Tablets','75','20','10.00');

DROP TABLE IF EXISTS `encounters`;
CREATE TABLE `encounters` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `hospital_id` int(10) unsigned NOT NULL,
  `version` int(10) unsigned NOT NULL DEFAULT 1,
  `patient` int(10) unsigned NOT NULL,
  `doctor` int(10) unsigned NOT NULL,
  `date` date NOT NULL,
  `reason` varchar(120) NOT NULL,
  `findings` text NOT NULL,
  `plan` text NOT NULL,
  `follow_up` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hospital_id` (`hospital_id`,`id`),
  KEY `hospital_id_2` (`hospital_id`,`patient`),
  KEY `hospital_id_3` (`hospital_id`,`doctor`),
  CONSTRAINT `hms_encounters_ibfk_1` FOREIGN KEY (`hospital_id`, `patient`) REFERENCES `patients` (`hospital_id`, `id`),
  CONSTRAINT `hms_encounters_ibfk_2` FOREIGN KEY (`hospital_id`, `doctor`) REFERENCES `doctors` (`hospital_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

DROP TABLE IF EXISTS `stock_movements`;
CREATE TABLE `stock_movements` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `hospital_id` int(10) unsigned NOT NULL,
  `item` int(10) unsigned NOT NULL,
  `actor` varchar(120) NOT NULL,
  `direction` varchar(12) NOT NULL,
  `quantity` int(10) unsigned NOT NULL,
  `balance` int(10) unsigned NOT NULL,
  `reference` varchar(120) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hospital_id` (`hospital_id`,`item`),
  KEY `hospital_id_2` (`hospital_id`,`id`),
  CONSTRAINT `hms_stock_movements_ibfk_1` FOREIGN KEY (`hospital_id`, `item`) REFERENCES `pharmacy` (`hospital_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

DROP TABLE IF EXISTS `portal_links`;
CREATE TABLE `portal_links` (
  `user_id` int(10) unsigned NOT NULL,
  `hospital_id` int(10) unsigned NOT NULL,
  `patient` int(10) unsigned DEFAULT NULL,
  `doctor` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `patient` (`patient`),
  UNIQUE KEY `doctor` (`doctor`),
  KEY `hospital_id` (`hospital_id`,`patient`),
  KEY `hospital_id_2` (`hospital_id`,`doctor`),
  CONSTRAINT `hms_portal_links_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `hms_portal_links_ibfk_2` FOREIGN KEY (`hospital_id`, `patient`) REFERENCES `patients` (`hospital_id`, `id`),
  CONSTRAINT `hms_portal_links_ibfk_3` FOREIGN KEY (`hospital_id`, `doctor`) REFERENCES `doctors` (`hospital_id`, `id`),
  CONSTRAINT `CONSTRAINT_1` CHECK (`patient` is null <> (`doctor` is null))
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

INSERT INTO `portal_links` (`user_id`,`hospital_id`,`patient`,`doctor`) VALUES ('2','1','1',NULL);
INSERT INTO `portal_links` (`user_id`,`hospital_id`,`patient`,`doctor`) VALUES ('3','1',NULL,'1');

DROP TABLE IF EXISTS `prescriptions`;
CREATE TABLE `prescriptions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `hospital_id` int(10) unsigned NOT NULL,
  `version` int(10) unsigned NOT NULL DEFAULT 1,
  `patient` int(10) unsigned NOT NULL,
  `doctor` int(10) unsigned NOT NULL,
  `date` date NOT NULL,
  `item` int(10) unsigned NOT NULL,
  `medicine` varchar(120) NOT NULL,
  `quantity` int(10) unsigned NOT NULL,
  `instructions` text NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Issued',
  PRIMARY KEY (`id`),
  KEY `hospital_id` (`hospital_id`,`item`),
  KEY `hospital_id_2` (`hospital_id`,`patient`),
  KEY `hospital_id_3` (`hospital_id`,`doctor`),
  CONSTRAINT `hms_prescriptions_ibfk_1` FOREIGN KEY (`hospital_id`, `patient`) REFERENCES `patients` (`hospital_id`, `id`),
  CONSTRAINT `hms_prescriptions_ibfk_2` FOREIGN KEY (`hospital_id`, `doctor`) REFERENCES `doctors` (`hospital_id`, `id`),
  CONSTRAINT `hms_prescriptions_ibfk_3` FOREIGN KEY (`hospital_id`, `item`) REFERENCES `pharmacy` (`hospital_id`, `id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

INSERT INTO `prescriptions` (`id`,`hospital_id`,`version`,`patient`,`doctor`,`date`,`item`,`medicine`,`quantity`,`instructions`,`status`) VALUES ('1','1','1','1','1','2026-12-01','1','Paracetamol','1','Demo prescription for portal preview only.','Issued');

DROP TABLE IF EXISTS `portal_demos`;
CREATE TABLE `portal_demos` (
  `role` varchar(24) NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`role`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `hms_portal_demos_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

INSERT INTO `portal_demos` (`role`,`user_id`) VALUES ('Super Admin','1');
INSERT INTO `portal_demos` (`role`,`user_id`) VALUES ('Patient','2');
INSERT INTO `portal_demos` (`role`,`user_id`) VALUES ('Doctor','3');
INSERT INTO `portal_demos` (`role`,`user_id`) VALUES ('Pharmacist','4');

DROP TABLE IF EXISTS `prescription_visits`;
CREATE TABLE `prescription_visits` (
  `prescription_id` int(10) unsigned NOT NULL,
  `appointment_id` int(10) unsigned DEFAULT NULL,
  `admission_id` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`prescription_id`),
  KEY `appointment_id` (`appointment_id`),
  KEY `admission_id` (`admission_id`),
  CONSTRAINT `hms_prescription_visits_ibfk_1` FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`id`),
  CONSTRAINT `hms_prescription_visits_ibfk_2` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`),
  CONSTRAINT `hms_prescription_visits_ibfk_3` FOREIGN KEY (`admission_id`) REFERENCES `admissions` (`id`),
  CONSTRAINT `CONSTRAINT_1` CHECK (`appointment_id` is null <> (`admission_id` is null))
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

SET FOREIGN_KEY_CHECKS = 1;
