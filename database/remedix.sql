-- =========================================================
-- Remedix - Online Pharmacy Platform
-- MySQL schema + demo data
-- Import in phpMyAdmin (XAMPP) or: mysql -u root < remedix.sql
-- Demo password for every account: password123
-- =========================================================
SET NAMES utf8mb4;
DROP DATABASE IF EXISTS remedix;
CREATE DATABASE remedix CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE remedix;
SET NAMES utf8mb4;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  phone VARCHAR(20) DEFAULT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('customer','pharmacist','delivery','admin') NOT NULL DEFAULT 'customer',
  status ENUM('active','pending','blocked') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE addresses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  label VARCHAR(50) NOT NULL DEFAULT 'Home',
  recipient VARCHAR(100) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  line1 VARCHAR(255) NOT NULL,
  area VARCHAR(100) NOT NULL,
  city VARCHAR(100) NOT NULL DEFAULT 'Dhaka',
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  icon VARCHAR(10) DEFAULT '💊',
  image VARCHAR(500) DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE brands (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE suppliers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  phone VARCHAR(20) DEFAULT NULL,
  email VARCHAR(150) DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE medicines (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  generic_name VARCHAR(150) NOT NULL,
  strength VARCHAR(50) DEFAULT NULL,
  form VARCHAR(50) DEFAULT 'Tablet',
  pack_size VARCHAR(50) DEFAULT NULL,
  category_id INT NOT NULL,
  brand_id INT NOT NULL,
  requires_prescription TINYINT(1) NOT NULL DEFAULT 0,
  price DECIMAL(10,2) NOT NULL,
  mrp DECIMAL(10,2) DEFAULT NULL,
  description TEXT,
  image VARCHAR(500) DEFAULT NULL,
  low_stock_threshold INT NOT NULL DEFAULT 20,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id),
  FOREIGN KEY (brand_id) REFERENCES brands(id),
  INDEX (name), INDEX (generic_name)
) ENGINE=InnoDB;

CREATE TABLE medicine_batches (
  id INT AUTO_INCREMENT PRIMARY KEY,
  medicine_id INT NOT NULL,
  supplier_id INT DEFAULT NULL,
  batch_no VARCHAR(50) NOT NULL,
  quantity INT NOT NULL DEFAULT 0,
  purchase_price DECIMAL(10,2) DEFAULT NULL,
  expiry_date DATE NOT NULL,
  received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON DELETE CASCADE,
  FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE cart_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  medicine_id INT NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  UNIQUE KEY (user_id, medicine_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE wishlist (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  medicine_id INT NOT NULL,
  UNIQUE KEY (user_id, medicine_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  address_id INT DEFAULT NULL,
  ship_to TEXT NOT NULL,
  status ENUM('Placed','Verified','Packed','Out for Delivery','Delivered','Cancelled') NOT NULL DEFAULT 'Placed',
  subtotal DECIMAL(10,2) NOT NULL,
  delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
  total DECIMAL(10,2) NOT NULL,
  payment_method VARCHAR(30) NOT NULL DEFAULT 'Cash on Delivery',
  payment_status ENUM('Unpaid','Paid') NOT NULL DEFAULT 'Unpaid',
  needs_prescription TINYINT(1) NOT NULL DEFAULT 0,
  delivery_man_id INT DEFAULT NULL,
  note VARCHAR(255) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (address_id) REFERENCES addresses(id) ON DELETE SET NULL,
  FOREIGN KEY (delivery_man_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  medicine_id INT NOT NULL,
  batch_id INT DEFAULT NULL,
  quantity INT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (medicine_id) REFERENCES medicines(id),
  FOREIGN KEY (batch_id) REFERENCES medicine_batches(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE order_status_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  status VARCHAR(30) NOT NULL,
  note VARCHAR(255) DEFAULT NULL,
  changed_by INT DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE prescriptions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  order_id INT DEFAULT NULL,
  file_path VARCHAR(255) NOT NULL,
  status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  reviewed_by INT DEFAULT NULL,
  customer_note VARCHAR(255) DEFAULT NULL,
  review_note VARCHAR(255) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  medicine_id INT NOT NULL,
  rating TINYINT NOT NULL,
  comment TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY (user_id, medicine_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE contact_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  message TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =========================================================
-- Demo data
-- =========================================================
-- password for all: password123
SET @pw = '$2y$10$c4088czU7R7Vo3MfjAvdyupbXoMixrxgmGRreAw31mWAat8Nh87bO';
INSERT INTO users (name,email,phone,password_hash,role,status) VALUES
('Remedix Admin','admin@remedix.com','01700000001',@pw,'admin','active'),
('Dr. Farhana Rahman','pharmacist@remedix.com','01700000002',@pw,'pharmacist','active'),
('Rakib Hasan','delivery@remedix.com','01700000003',@pw,'delivery','active'),
('Nusrat Jahan','customer@remedix.com','01700000004',@pw,'customer','active'),
('Tanvir Ahmed','tanvir@example.com','01700000005',@pw,'customer','active'),
('Sabbir Hossain','pharmacist2@remedix.com','01700000006',@pw,'pharmacist','pending'),
('Mehedi Alam','delivery2@remedix.com','01700000007',@pw,'delivery','pending');

INSERT INTO addresses (user_id,label,recipient,phone,line1,area,city) VALUES
(4,'Home','Nusrat Jahan','01700000004','House 12, Road 5','Dhanmondi','Dhaka'),
(5,'Office','Tanvir Ahmed','01700000005','251/A Tejgaon I/A','Tejgaon','Dhaka');

INSERT INTO categories (name,icon,image) VALUES
('Pain & Fever','🤒','https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?auto=format&fit=crop&w=600&q=70'),
('Antibiotics','💊','https://images.unsplash.com/photo-1587854692152-cbe660dbde88?auto=format&fit=crop&w=600&q=70'),
('Gastric & Digestive','🫃','https://images.unsplash.com/photo-1573883430697-4c3479aae6b9?auto=format&fit=crop&w=600&q=70'),
('Diabetes Care','🩸','https://images.unsplash.com/photo-1588718889344-f7bd7a565d20?auto=format&fit=crop&w=600&q=70'),
('Heart & Blood Pressure','❤️','https://images.unsplash.com/photo-1581159186721-b68b78da4ec9?auto=format&fit=crop&w=600&q=70'),
('Allergy & Cold','🤧','https://images.unsplash.com/photo-1607619056574-7b8d3ee536b2?auto=format&fit=crop&w=600&q=70'),
('Vitamins & Supplements','🍊','https://images.unsplash.com/photo-1624362772755-4d5843e67047?auto=format&fit=crop&w=600&q=70'),
('Baby & Mom Care','🍼','https://images.unsplash.com/photo-1582486225644-aeacf6aa0b1b?auto=format&fit=crop&w=600&q=70'),
('Personal & Skin Care','🧴','https://images.unsplash.com/photo-1619451427882-6aaaded0cc61?auto=format&fit=crop&w=600&q=70'),
('Medical Devices','🩺','https://images.unsplash.com/photo-1603398938378-e54eab446dde?auto=format&fit=crop&w=600&q=70');

INSERT INTO brands (name) VALUES
('Square Pharmaceuticals'),('Beximco Pharma'),('Incepta Pharma'),('Renata Limited'),
('ACI Limited'),('Eskayef (SK+F)'),('Healthcare Pharma'),('Opsonin Pharma'),('Remedix Care');

INSERT INTO suppliers (name,phone,email) VALUES
('MediLink Distributors','01811000001','sales@medilink.example'),
('HealthBridge Supply Co.','01811000002','orders@healthbridge.example'),
('Dhaka Pharma Wholesale','01811000003','info@dpw.example');

SET @u = 'https://images.unsplash.com/photo-';
SET @q = '?auto=format&fit=crop&w=600&q=70';
INSERT INTO medicines (name,generic_name,strength,form,pack_size,category_id,brand_id,requires_prescription,price,mrp,description,image) VALUES
('Paracetamol 500','Paracetamol','500 mg','Tablet','10 tablets / strip',1,2,0,12.00,12.00,'Fast relief from fever, headache, toothache and mild to moderate body pain. Take with water after meals.',CONCAT(@u,'1584308666744-24d5c474f2ae',@q)),
('Paracetamol Extra','Paracetamol + Caffeine','500 mg + 65 mg','Tablet','10 tablets / strip',1,1,0,25.00,25.00,'Paracetamol with caffeine for stronger relief from tension headache and migraine.',CONCAT(@u,'1573883430697-4c3479aae6b9',@q)),
('Ibuprofen 400','Ibuprofen','400 mg','Tablet','10 tablets / strip',1,3,0,30.00,32.00,'Non-steroidal anti-inflammatory for pain, swelling and fever.',CONCAT(@u,'1631549916768-4119b2e5f926',@q)),
('Naproxen 500','Naproxen','500 mg','Tablet','10 tablets / strip',1,6,1,85.00,90.00,'Long-acting anti-inflammatory used for arthritis and musculoskeletal pain.',CONCAT(@u,'1588718889344-f7bd7a565d20',@q)),
('Azithromycin 500','Azithromycin','500 mg','Tablet','3 tablets / strip',2,1,1,105.00,105.00,'Macrolide antibiotic for respiratory, skin and ear infections. Prescription required.',CONCAT(@u,'1587854692152-cbe660dbde88',@q)),
('Amoxicillin 500','Amoxicillin','500 mg','Capsule','10 capsules / strip',2,3,1,90.00,95.00,'Broad-spectrum penicillin antibiotic. Complete the full course as prescribed.',CONCAT(@u,'1607619056574-7b8d3ee536b2',@q)),
('Cefixime 200','Cefixime','200 mg','Capsule','6 capsules / strip',2,4,1,210.00,210.00,'Third-generation cephalosporin for urinary tract and respiratory infections.',CONCAT(@u,'1628771065518-0d82f1938462',@q)),
('Ciprofloxacin 500','Ciprofloxacin','500 mg','Tablet','10 tablets / strip',2,8,1,150.00,150.00,'Fluoroquinolone antibiotic for bacterial infections.',CONCAT(@u,'1562243061-204550d8a2c9',@q)),
('Omeprazole 20','Omeprazole','20 mg','Capsule','14 capsules / strip',3,1,0,70.00,70.00,'Proton pump inhibitor for acidity, heartburn and gastric ulcer.',CONCAT(@u,'1471864190281-a93a3070b6de',@q)),
('Esomeprazole 40','Esomeprazole','40 mg','Tablet','10 tablets / strip',3,3,0,100.00,100.00,'Reduces stomach acid; used for GERD and peptic ulcer.',CONCAT(@u,'1512069772995-ec65ed45afd6',@q)),
('Antacid Plus Suspension','Aluminium + Magnesium Hydroxide','200 ml','Suspension','1 bottle',3,5,0,95.00,100.00,'Quick relief from acidity, indigestion and bloating.',CONCAT(@u,'1631980837306-accb9a02568b',@q)),
('Metformin 500','Metformin Hydrochloride','500 mg','Tablet','10 tablets / strip',4,1,1,40.00,40.00,'First-line therapy for type 2 diabetes. Take with meals.',CONCAT(@u,'1607874963930-2edecc67a25a',@q)),
('Gliclazide 80','Gliclazide','80 mg','Tablet','10 tablets / strip',4,6,1,80.00,80.00,'Sulfonylurea that helps control blood sugar in type 2 diabetes.',CONCAT(@u,'1622227922682-56c92e523e58',@q)),
('Amlodipine 5','Amlodipine','5 mg','Tablet','10 tablets / strip',5,3,1,50.00,50.00,'Calcium channel blocker for high blood pressure and angina.',CONCAT(@u,'1581159186721-b68b78da4ec9',@q)),
('Losartan 50','Losartan Potassium','50 mg','Tablet','10 tablets / strip',5,1,1,80.00,80.00,'Angiotensin receptor blocker for hypertension.',CONCAT(@u,'1563213126-a4273aed2016',@q)),
('Fexofenadine 120','Fexofenadine','120 mg','Tablet','10 tablets / strip',6,4,0,90.00,90.00,'Non-drowsy antihistamine for seasonal allergy and hay fever.',CONCAT(@u,'1607619056574-7b8d3ee536b2',@q)),
('Cetirizine 10','Cetirizine','10 mg','Tablet','10 tablets / strip',6,7,0,30.00,30.00,'Relieves sneezing, runny nose and itchy eyes.',CONCAT(@u,'1573883430697-4c3479aae6b9',@q)),
('Cough Relief Syrup','Dextromethorphan + Guaifenesin','100 ml','Syrup','1 bottle',6,5,0,85.00,90.00,'Soothes dry and chesty cough.',CONCAT(@u,'1728931710064-57f73342f5f5',@q)),
('Vitamin C 1000','Ascorbic Acid','1000 mg','Effervescent','10 tablets / tube',7,9,0,180.00,200.00,'Immune support with high-strength vitamin C.',CONCAT(@u,'1707129785947-ddc627a8bab9',@q)),
('Calcium + D3','Calcium Carbonate + Vitamin D3','500 mg + 200 IU','Tablet','30 tablets / bottle',7,1,0,300.00,320.00,'Supports strong bones and teeth.',CONCAT(@u,'1624362772755-4d5843e67047',@q)),
('Omega-3 Fish Oil','Omega-3 Fatty Acids','1000 mg','Softgel','30 softgels / bottle',7,9,0,550.00,600.00,'Heart and brain health support.',CONCAT(@u,'1565071783280-719b01b29912',@q)),
('Baby Gentle Lotion','Moisturising Lotion','200 ml','Lotion','1 bottle',8,9,0,320.00,350.00,'Mild, fragrance-free lotion for delicate baby skin.',CONCAT(@u,'1620916566398-39f1143ab7be',@q)),
('Zinc Drops for Kids','Zinc Sulfate','10 mg/ml','Drops','15 ml',8,4,0,60.00,60.00,'Zinc supplement for children, supports growth and immunity.',CONCAT(@u,'1627467959547-8e44da7aa00a',@q)),
('Hydrating Face Serum','Hyaluronic Acid','2%','Serum','30 ml',9,9,0,650.00,750.00,'Lightweight serum for deep hydration.',CONCAT(@u,'1608571423902-eed4a5ad8108',@q)),
('Moisturising Body Lotion','Glycerin + Shea Butter','250 ml','Lotion','1 bottle',9,5,0,380.00,420.00,'Daily body lotion for soft, smooth skin.',CONCAT(@u,'1619451427882-6aaaded0cc61',@q)),
('Healing Cream','Zinc Oxide + Panthenol','50 g','Cream','1 tube',9,6,0,150.00,160.00,'Soothes minor cuts, rashes and dry patches.',CONCAT(@u,'1585945037805-5fd82c2e60b1',@q)),
('Home Care Health Kit','Thermometer + Stethoscope + Bandages','Kit','Device','1 kit',10,9,0,2450.00,2800.00,'Complete home first-aid and monitoring kit.',CONCAT(@u,'1603398938378-e54eab446dde',@q)),
('Professional Stethoscope','Dual-head Stethoscope','-','Device','1 piece',10,9,0,1850.00,2100.00,'Clear acoustic stethoscope for students and professionals.',CONCAT(@u,'1655313719493-16ebe4906441',@q));

-- Batches (dates relative to import day so alerts always demo nicely)
INSERT INTO medicine_batches (medicine_id,supplier_id,batch_no,quantity,purchase_price,expiry_date) VALUES
(1,1,'PCM-2401',500,8.00,DATE_ADD(CURDATE(),INTERVAL 540 DAY)),
(1,2,'PCM-2311',40,8.00,DATE_ADD(CURDATE(),INTERVAL 20 DAY)),
(2,1,'PCX-2402',200,18.00,DATE_ADD(CURDATE(),INTERVAL 400 DAY)),
(3,2,'IBU-2403',150,22.00,DATE_ADD(CURDATE(),INTERVAL 365 DAY)),
(4,3,'NAP-2404',12,60.00,DATE_ADD(CURDATE(),INTERVAL 300 DAY)),
(5,1,'AZI-2405',120,80.00,DATE_ADD(CURDATE(),INTERVAL 450 DAY)),
(6,2,'AMX-2406',90,65.00,DATE_ADD(CURDATE(),INTERVAL 380 DAY)),
(6,2,'AMX-2310',25,65.00,DATE_SUB(CURDATE(),INTERVAL 10 DAY)),
(7,3,'CFX-2407',60,170.00,DATE_ADD(CURDATE(),INTERVAL 500 DAY)),
(8,1,'CIP-2408',15,110.00,DATE_ADD(CURDATE(),INTERVAL 45 DAY)),
(9,1,'OME-2409',300,50.00,DATE_ADD(CURDATE(),INTERVAL 600 DAY)),
(10,2,'ESO-2410',180,75.00,DATE_ADD(CURDATE(),INTERVAL 420 DAY)),
(11,3,'ANT-2411',70,70.00,DATE_ADD(CURDATE(),INTERVAL 250 DAY)),
(12,1,'MET-2412',400,28.00,DATE_ADD(CURDATE(),INTERVAL 700 DAY)),
(13,2,'GLI-2413',8,60.00,DATE_ADD(CURDATE(),INTERVAL 330 DAY)),
(14,3,'AML-2414',260,35.00,DATE_ADD(CURDATE(),INTERVAL 480 DAY)),
(15,1,'LOS-2415',140,60.00,DATE_ADD(CURDATE(),INTERVAL 390 DAY)),
(16,2,'FEX-2416',110,65.00,DATE_ADD(CURDATE(),INTERVAL 15 DAY)),
(16,2,'FEX-2501',100,65.00,DATE_ADD(CURDATE(),INTERVAL 520 DAY)),
(17,3,'CET-2417',350,20.00,DATE_ADD(CURDATE(),INTERVAL 610 DAY)),
(18,1,'CRS-2418',55,60.00,DATE_ADD(CURDATE(),INTERVAL 200 DAY)),
(19,2,'VTC-2419',90,130.00,DATE_ADD(CURDATE(),INTERVAL 365 DAY)),
(20,3,'CAL-2420',75,220.00,DATE_ADD(CURDATE(),INTERVAL 540 DAY)),
(21,1,'OMG-2421',40,420.00,DATE_ADD(CURDATE(),INTERVAL 480 DAY)),
(22,2,'BBL-2422',35,240.00,DATE_ADD(CURDATE(),INTERVAL 700 DAY)),
(23,3,'ZNC-2423',18,40.00,DATE_ADD(CURDATE(),INTERVAL 25 DAY)),
(24,1,'SER-2424',30,480.00,DATE_ADD(CURDATE(),INTERVAL 730 DAY)),
(25,2,'BDL-2425',45,280.00,DATE_ADD(CURDATE(),INTERVAL 730 DAY)),
(26,3,'HLC-2426',65,110.00,DATE_ADD(CURDATE(),INTERVAL 500 DAY)),
(27,1,'KIT-2427',20,1900.00,DATE_ADD(CURDATE(),INTERVAL 1500 DAY)),
(28,2,'STH-2428',10,1400.00,DATE_ADD(CURDATE(),INTERVAL 1800 DAY));

-- Demo orders (past months, for dashboard charts)
INSERT INTO orders (user_id,address_id,ship_to,status,subtotal,delivery_fee,total,payment_status,needs_prescription,delivery_man_id,created_at) VALUES
(4,1,'Nusrat Jahan, 01700000004, House 12, Road 5, Dhanmondi, Dhaka','Delivered',300.00,60,360.00,'Paid',0,3,DATE_SUB(NOW(),INTERVAL 150 DAY)),
(5,2,'Tanvir Ahmed, 01700000005, 251/A Tejgaon I/A, Tejgaon, Dhaka','Delivered',575.00,60,635.00,'Paid',1,3,DATE_SUB(NOW(),INTERVAL 120 DAY)),
(4,1,'Nusrat Jahan, 01700000004, House 12, Road 5, Dhanmondi, Dhaka','Delivered',680.00,60,740.00,'Paid',0,3,DATE_SUB(NOW(),INTERVAL 90 DAY)),
(5,2,'Tanvir Ahmed, 01700000005, 251/A Tejgaon I/A, Tejgaon, Dhaka','Delivered',1154.00,0,1154.00,'Paid',0,3,DATE_SUB(NOW(),INTERVAL 60 DAY)),
(4,1,'Nusrat Jahan, 01700000004, House 12, Road 5, Dhanmondi, Dhaka','Delivered',2450.00,0,2450.00,'Paid',0,3,DATE_SUB(NOW(),INTERVAL 30 DAY)),
(5,2,'Tanvir Ahmed, 01700000005, 251/A Tejgaon I/A, Tejgaon, Dhaka','Delivered',417.00,60,477.00,'Paid',0,3,DATE_SUB(NOW(),INTERVAL 8 DAY)),
(4,1,'Nusrat Jahan, 01700000004, House 12, Road 5, Dhanmondi, Dhaka','Placed',105.00,60,165.00,'Unpaid',1,NULL,DATE_SUB(NOW(),INTERVAL 1 DAY));

INSERT INTO order_items (order_id,medicine_id,batch_id,quantity,price) VALUES
(1,1,1,10,12.00),(1,19,22,1,180.00),
(2,5,6,2,105.00),(2,9,11,3,70.00),(2,17,20,2,30.00),(2,11,13,1,95.00),
(3,20,23,1,300.00),(3,25,28,1,380.00),
(4,21,24,2,550.00),(4,17,20,1,30.00),(4,1,1,2,12.00),
(5,27,30,1,2450.00),
(6,25,28,1,380.00),(6,2,3,1,25.00),(6,1,1,1,12.00),
(7,5,NULL,1,105.00);

INSERT INTO order_status_history (order_id,status,note,changed_by,created_at) VALUES
(1,'Placed','Order placed by customer',4,DATE_SUB(NOW(),INTERVAL 150 DAY)),(1,'Delivered','Cash collected',3,DATE_SUB(NOW(),INTERVAL 149 DAY)),
(2,'Placed','Order placed by customer',5,DATE_SUB(NOW(),INTERVAL 120 DAY)),(2,'Delivered','Cash collected',3,DATE_SUB(NOW(),INTERVAL 119 DAY)),
(3,'Placed','Order placed by customer',4,DATE_SUB(NOW(),INTERVAL 90 DAY)),(3,'Delivered','Cash collected',3,DATE_SUB(NOW(),INTERVAL 89 DAY)),
(4,'Placed','Order placed by customer',5,DATE_SUB(NOW(),INTERVAL 60 DAY)),(4,'Delivered','Cash collected',3,DATE_SUB(NOW(),INTERVAL 59 DAY)),
(5,'Placed','Order placed by customer',4,DATE_SUB(NOW(),INTERVAL 30 DAY)),(5,'Delivered','Cash collected',3,DATE_SUB(NOW(),INTERVAL 29 DAY)),
(6,'Placed','Order placed by customer',5,DATE_SUB(NOW(),INTERVAL 8 DAY)),(6,'Delivered','Cash collected',3,DATE_SUB(NOW(),INTERVAL 7 DAY)),
(7,'Placed','Order placed by customer. Awaiting prescription review.',4,DATE_SUB(NOW(),INTERVAL 1 DAY));

INSERT INTO prescriptions (user_id,order_id,file_path,status,reviewed_by,created_at) VALUES
(5,2,'sample-prescription.png','Approved',2,DATE_SUB(NOW(),INTERVAL 120 DAY)),
(4,7,'sample-prescription.png','Pending',NULL,DATE_SUB(NOW(),INTERVAL 1 DAY));

INSERT INTO reviews (user_id,medicine_id,rating,comment) VALUES
(4,1,5,'Works fast and delivery was quick. Genuine product.'),
(5,9,4,'Good for my acidity. Packaging was neat.'),
(4,27,5,'Very useful kit for home. Great value.'),
(5,21,4,'Good quality softgels, no fishy aftertaste.');
