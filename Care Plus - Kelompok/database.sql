CREATE DATABASE IF NOT EXISTS careplus
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE careplus;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('pasien', 'dokter', 'apoteker', 'ojek', 'admin') NOT NULL,
  status ENUM('pending', 'verified', 'rejected') NOT NULL DEFAULT 'pending',
  detail VARCHAR(190) NULL,
  photo_path VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role_status (role, status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS medicines (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(150) NOT NULL,
  category VARCHAR(100) NOT NULL,
  product_type ENUM('bebas', 'resep') NOT NULL DEFAULT 'bebas',
  description VARCHAR(255) NOT NULL,
  keywords VARCHAR(255) NOT NULL DEFAULT '',
  price INT UNSIGNED NOT NULL,
  stock INT UNSIGNED NOT NULL DEFAULT 0,
  image_path VARCHAR(255) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  KEY idx_medicines_active_name (active, name),
  FULLTEXT KEY ft_medicines_search (name, category, description, keywords)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pharmacy_inventory (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pharmacy_id INT UNSIGNED NOT NULL,
  medicine_id INT UNSIGNED NOT NULL,
  price INT UNSIGNED NOT NULL,
  stock INT UNSIGNED NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pharmacy_inventory_medicine (pharmacy_id, medicine_id),
  KEY idx_pharmacy_inventory_available (pharmacy_id, active, medicine_id),
  CONSTRAINT fk_pharmacy_inventory_pharmacy FOREIGN KEY (pharmacy_id) REFERENCES users (id),
  CONSTRAINT fk_pharmacy_inventory_medicine FOREIGN KEY (medicine_id) REFERENCES medicines (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS consultations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  patient_id INT UNSIGNED NOT NULL,
  doctor_id INT UNSIGNED NOT NULL,
  complaint TEXT NOT NULL,
  status ENUM('menunggu', 'berlangsung', 'selesai') NOT NULL DEFAULT 'menunggu',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_consult_patient (patient_id, created_at),
  KEY idx_consult_doctor (doctor_id, status, created_at),
  CONSTRAINT fk_consult_patient FOREIGN KEY (patient_id) REFERENCES users (id),
  CONSTRAINT fk_consult_doctor FOREIGN KEY (doctor_id) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS messages (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  consultation_id INT UNSIGNED NOT NULL,
  sender_id INT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_messages_consult (consultation_id, created_at),
  CONSTRAINT fk_message_consult FOREIGN KEY (consultation_id) REFERENCES consultations (id) ON DELETE CASCADE,
  CONSTRAINT fk_message_sender FOREIGN KEY (sender_id) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS prescriptions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  consultation_id INT UNSIGNED NOT NULL,
  diagnosis VARCHAR(255) NOT NULL,
  instructions VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_prescription_consult (consultation_id),
  CONSTRAINT fk_prescription_consult FOREIGN KEY (consultation_id) REFERENCES consultations (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS prescription_items (
  prescription_id INT UNSIGNED NOT NULL,
  medicine_id INT UNSIGNED NOT NULL,
  quantity SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (prescription_id, medicine_id),
  CONSTRAINT fk_prescription_item_prescription FOREIGN KEY (prescription_id) REFERENCES prescriptions (id) ON DELETE CASCADE,
  CONSTRAINT fk_prescription_item_medicine FOREIGN KEY (medicine_id) REFERENCES medicines (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bmi_records (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  patient_id INT UNSIGNED NOT NULL,
  height_cm DECIMAL(5, 1) NOT NULL,
  weight_kg DECIMAL(5, 1) NOT NULL,
  bmi DECIMAL(4, 1) NOT NULL,
  category VARCHAR(20) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_bmi_patient (patient_id, created_at),
  CONSTRAINT fk_bmi_patient FOREIGN KEY (patient_id) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  patient_id INT UNSIGNED NOT NULL,
  pharmacy_id INT UNSIGNED NOT NULL,
  driver_id INT UNSIGNED NULL,
  address TEXT NOT NULL,
  total INT UNSIGNED NOT NULL,
  status ENUM('diproses', 'siap_diantar', 'dalam_perjalanan', 'selesai') NOT NULL DEFAULT 'diproses',
  payment_status ENUM('belum_bayar', 'lunas') NOT NULL DEFAULT 'belum_bayar',
  paid_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_orders_patient (patient_id, created_at),
  KEY idx_orders_pharmacy (pharmacy_id, status, created_at),
  KEY idx_orders_driver (driver_id, status, created_at),
  KEY idx_orders_dispatch (status, driver_id),
  CONSTRAINT fk_order_patient FOREIGN KEY (patient_id) REFERENCES users (id),
  CONSTRAINT fk_order_pharmacy FOREIGN KEY (pharmacy_id) REFERENCES users (id),
  CONSTRAINT fk_order_driver FOREIGN KEY (driver_id) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id INT UNSIGNED NOT NULL,
  medicine_id INT UNSIGNED NOT NULL,
  quantity SMALLINT UNSIGNED NOT NULL,
  unit_price INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_order_medicine (order_id, medicine_id),
  CONSTRAINT fk_order_item_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
  CONSTRAINT fk_order_item_medicine FOREIGN KEY (medicine_id) REFERENCES medicines (id)
) ENGINE=InnoDB;

INSERT INTO medicines (id, name, category, product_type, description, keywords, price, stock, image_path) VALUES
(1, 'Paracetamol 500 mg', 'Demam & nyeri', 'bebas', 'Membantu meredakan demam dan nyeri ringan.', 'demam sakit kepala nyeri gigi', 5000, 100, 'assets/medicine-packs.jpg'),
(2, 'Antasida Doen', 'Pencernaan', 'bebas', 'Tablet kunyah untuk membantu meredakan gejala maag.', 'maag nyeri ulu hati kembung', 6000, 80, 'assets/medicine-blister.jpg'),
(3, 'Oralit', 'Pencernaan', 'bebas', 'Larutan rehidrasi oral untuk membantu mengganti cairan tubuh.', 'diare mencret dehidrasi', 3000, 100, 'assets/medicine-packs.jpg'),
(4, 'CTM 4 mg', 'Alergi', 'bebas', 'Obat antihistamin untuk membantu meredakan gejala alergi.', 'alergi pilek bersin gatal', 2500, 80, 'assets/medicine-blister.jpg'),
(5, 'OBH Combi', 'Batuk & flu', 'bebas', 'Sirup untuk membantu meredakan batuk.', 'batuk berdahak flu', 18000, 50, 'assets/medicine-bottle.jpg'),
(6, 'Vitamin C 500 mg', 'Vitamin', 'bebas', 'Suplemen vitamin C untuk membantu menjaga daya tahan tubuh.', 'daya tahan tubuh sariawan vitamin', 12000, 100, 'assets/medicine-capsules.jpg'),
(7, 'Salep Hidrokortison 1%', 'Perawatan kulit', 'bebas', 'Salep topikal untuk membantu meredakan peradangan kulit ringan.', 'gatal ruam kulit', 15000, 30, 'assets/medicine-bottle.jpg'),
(8, 'Ambroxol 30 mg', 'Batuk & flu', 'bebas', 'Obat mukolitik untuk membantu mengencerkan dahak.', 'batuk berdahak', 8000, 60, 'assets/medicine-blister.jpg'),
(9, 'Amoxicillin 500 mg', 'Antibiotik', 'resep', 'Antibiotik yang hanya boleh digunakan sesuai resep dan arahan dokter.', 'infeksi bakteri radang tenggorokan', 20000, 30, 'assets/medicine-capsules.jpg'),
(10, 'Ibuprofen 400 mg', 'Demam & nyeri', 'resep', 'Obat antiinflamasi yang digunakan sesuai resep dan arahan dokter.', 'nyeri radang demam', 9000, 30, 'assets/medicine-packs.jpg')
ON DUPLICATE KEY UPDATE
  name = VALUES(name),
  category = VALUES(category),
  product_type = VALUES(product_type),
  description = VALUES(description),
  keywords = VALUES(keywords),
  price = VALUES(price),
  image_path = VALUES(image_path);
