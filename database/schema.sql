CREATE TABLE IF NOT EXISTS hospitals (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL UNIQUE, city VARCHAR(120) NOT NULL, capacity SMALLINT UNSIGNED NOT NULL DEFAULT 24,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, hospital_id INT UNSIGNED NOT NULL, name VARCHAR(120) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, role VARCHAR(24) NOT NULL,
 active BOOLEAN NOT NULL DEFAULT TRUE, FOREIGN KEY(hospital_id) REFERENCES hospitals(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS login_limits (bucket CHAR(64) PRIMARY KEY, failures INT NOT NULL, expires BIGINT NOT NULL) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS audit (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, hospital_id INT UNSIGNED NOT NULL, actor VARCHAR(120) NOT NULL,
 action VARCHAR(32) NOT NULL, kind VARCHAR(32) NOT NULL, record_id INT UNSIGNED NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX(hospital_id,id), FOREIGN KEY(hospital_id) REFERENCES hospitals(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS patients (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, hospital_id INT UNSIGNED NOT NULL, version INT UNSIGNED NOT NULL DEFAULT 1,
 `name` VARCHAR(120), `phone` VARCHAR(40), `dob` DATE, `gender` VARCHAR(20), `address` VARCHAR(255), `blood` VARCHAR(12),
 UNIQUE KEY(hospital_id,id), FOREIGN KEY(hospital_id) REFERENCES hospitals(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS doctors (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, hospital_id INT UNSIGNED NOT NULL, version INT UNSIGNED NOT NULL DEFAULT 1,
 `name` VARCHAR(120), `department` VARCHAR(64), `phone` VARCHAR(40),
 UNIQUE KEY(hospital_id,id), FOREIGN KEY(hospital_id) REFERENCES hospitals(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS appointments (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, hospital_id INT UNSIGNED NOT NULL, version INT UNSIGNED NOT NULL DEFAULT 1,
 `patient` INT UNSIGNED, `doctor` INT UNSIGNED, `date` DATE, `time` TIME, `type` VARCHAR(32), `status` VARCHAR(24), `notes` TEXT,
 UNIQUE KEY(hospital_id,id), FOREIGN KEY(hospital_id) REFERENCES hospitals(id),
 FOREIGN KEY(hospital_id,patient) REFERENCES patients(hospital_id,id),
 FOREIGN KEY(hospital_id,doctor) REFERENCES doctors(hospital_id,id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS admissions (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, hospital_id INT UNSIGNED NOT NULL, version INT UNSIGNED NOT NULL DEFAULT 1,
 `patient` INT UNSIGNED, `doctor` INT UNSIGNED, `date` DATE, `bed` VARCHAR(20), `status` VARCHAR(24), `notes` TEXT,
 UNIQUE KEY(hospital_id,id), FOREIGN KEY(hospital_id) REFERENCES hospitals(id),
 FOREIGN KEY(hospital_id,patient) REFERENCES patients(hospital_id,id),
 FOREIGN KEY(hospital_id,doctor) REFERENCES doctors(hospital_id,id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS billing (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, hospital_id INT UNSIGNED NOT NULL, version INT UNSIGNED NOT NULL DEFAULT 1,
 `patient` INT UNSIGNED, `date` DATE, `description` VARCHAR(255), `amount` DECIMAL(12,2), `status` VARCHAR(24),
 UNIQUE KEY(hospital_id,id), FOREIGN KEY(hospital_id) REFERENCES hospitals(id),
 FOREIGN KEY(hospital_id,patient) REFERENCES patients(hospital_id,id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS laboratory (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, hospital_id INT UNSIGNED NOT NULL, version INT UNSIGNED NOT NULL DEFAULT 1,
 `patient` INT UNSIGNED, `doctor` INT UNSIGNED, `date` DATE, `test` VARCHAR(120), `status` VARCHAR(24), `result` TEXT,
 UNIQUE KEY(hospital_id,id), FOREIGN KEY(hospital_id) REFERENCES hospitals(id),
 FOREIGN KEY(hospital_id,patient) REFERENCES patients(hospital_id,id),
 FOREIGN KEY(hospital_id,doctor) REFERENCES doctors(hospital_id,id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS pharmacy (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, hospital_id INT UNSIGNED NOT NULL, version INT UNSIGNED NOT NULL DEFAULT 1,
 `name` VARCHAR(120), `unit` VARCHAR(20), `quantity` INT UNSIGNED, `reorder` INT UNSIGNED, `price` DECIMAL(12,2),
 UNIQUE KEY(hospital_id,id), FOREIGN KEY(hospital_id) REFERENCES hospitals(id)
) ENGINE=InnoDB;


CREATE TABLE IF NOT EXISTS encounters (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, hospital_id INT UNSIGNED NOT NULL, version INT UNSIGNED NOT NULL DEFAULT 1,
 patient INT UNSIGNED NOT NULL, doctor INT UNSIGNED NOT NULL, date DATE NOT NULL, reason VARCHAR(120) NOT NULL,
 findings TEXT NOT NULL, plan TEXT NOT NULL, follow_up DATE NULL,
 UNIQUE KEY(hospital_id,id),
 FOREIGN KEY(hospital_id,patient) REFERENCES patients(hospital_id,id),
 FOREIGN KEY(hospital_id,doctor) REFERENCES doctors(hospital_id,id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS stock_movements (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, hospital_id INT UNSIGNED NOT NULL, item INT UNSIGNED NOT NULL,
 actor VARCHAR(120) NOT NULL, direction VARCHAR(12) NOT NULL, quantity INT UNSIGNED NOT NULL,
 balance INT UNSIGNED NOT NULL, reference VARCHAR(120) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(hospital_id,item) REFERENCES pharmacy(hospital_id,id), INDEX(hospital_id,id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS portal_links (
 user_id INT UNSIGNED PRIMARY KEY, hospital_id INT UNSIGNED NOT NULL,
 patient INT UNSIGNED NULL, doctor INT UNSIGNED NULL, UNIQUE(patient), UNIQUE(doctor),
 FOREIGN KEY(user_id) REFERENCES users(id),
 FOREIGN KEY(hospital_id,patient) REFERENCES patients(hospital_id,id),
 FOREIGN KEY(hospital_id,doctor) REFERENCES doctors(hospital_id,id),
 CHECK ((patient IS NULL) <> (doctor IS NULL))
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS prescriptions (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, hospital_id INT UNSIGNED NOT NULL,
 version INT UNSIGNED NOT NULL DEFAULT 1, patient INT UNSIGNED NOT NULL, doctor INT UNSIGNED NOT NULL,
 date DATE NOT NULL, item INT UNSIGNED NOT NULL, medicine VARCHAR(120) NOT NULL, quantity INT UNSIGNED NOT NULL,
 instructions TEXT NOT NULL, status VARCHAR(20) NOT NULL DEFAULT 'Issued',
 FOREIGN KEY(hospital_id,patient) REFERENCES patients(hospital_id,id),
 FOREIGN KEY(hospital_id,doctor) REFERENCES doctors(hospital_id,id),
 FOREIGN KEY(hospital_id,item) REFERENCES pharmacy(hospital_id,id),
 INDEX(hospital_id,patient), INDEX(hospital_id,doctor)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS portal_demos (
 role VARCHAR(24) PRIMARY KEY, user_id INT UNSIGNED NOT NULL UNIQUE, FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS prescription_visits (
 prescription_id INT UNSIGNED PRIMARY KEY,
 appointment_id INT UNSIGNED NULL,
 admission_id INT UNSIGNED NULL,
 FOREIGN KEY (prescription_id) REFERENCES prescriptions(id),
 FOREIGN KEY (appointment_id) REFERENCES appointments(id),
 FOREIGN KEY (admission_id) REFERENCES admissions(id),
 CHECK ((appointment_id IS NULL) <> (admission_id IS NULL))
) ENGINE=InnoDB;
