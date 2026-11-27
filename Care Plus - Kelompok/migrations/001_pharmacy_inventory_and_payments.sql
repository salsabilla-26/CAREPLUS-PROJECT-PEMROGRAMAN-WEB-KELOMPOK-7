ALTER TABLE orders
  ADD COLUMN payment_status ENUM('belum_bayar', 'lunas') NOT NULL DEFAULT 'belum_bayar' AFTER status,
  ADD COLUMN paid_at TIMESTAMP NULL DEFAULT NULL AFTER payment_status;

UPDATE orders
SET payment_status = 'lunas', paid_at = created_at;

CREATE TABLE pharmacy_inventory (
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

INSERT INTO pharmacy_inventory (pharmacy_id, medicine_id, price, stock, active)
SELECT u.id, m.id, m.price, m.stock, m.active
FROM users u
CROSS JOIN medicines m
WHERE u.role = 'apoteker' AND u.status = 'verified';
