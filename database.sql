CREATE DATABASE IF NOT EXISTS bearmin2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bearmin2;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS purchase_lines, purchases, stay_guests, booking_items, bookings, cash_vouchers, cash_types, suppliers, customers, settings, items, rooms, room_types, areas, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  pass VARCHAR(255) NOT NULL,
  ho_ten VARCHAR(100) NOT NULL,
  vai_tro ENUM('admin','letan') NOT NULL DEFAULT 'letan',
  active TINYINT NOT NULL DEFAULT 1,
  tao_luc TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE areas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ten VARCHAR(100) NOT NULL UNIQUE,
  active TINYINT NOT NULL DEFAULT 1
);

CREATE TABLE room_types (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ma VARCHAR(20) UNIQUE,
  ten VARCHAR(150) NOT NULL,
  gia_gio INT NOT NULL DEFAULT 0,
  gia_ngay INT NOT NULL DEFAULT 0,
  gia_dem INT NOT NULL DEFAULT 0,
  phu_thu_som INT NOT NULL DEFAULT 0,
  phu_thu_muon INT NOT NULL DEFAULT 0,
  suc_chua TINYINT NOT NULL DEFAULT 2,
  mo_ta TEXT,
  active TINYINT NOT NULL DEFAULT 1
);

CREATE TABLE rooms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ten VARCHAR(50) NOT NULL UNIQUE,
  area_id INT NULL,
  type_id INT NOT NULL,
  tinh_trang ENUM('sach','chua_don','bao_tri') NOT NULL DEFAULT 'sach',
  ghi_chu VARCHAR(255),
  active TINYINT NOT NULL DEFAULT 1,
  FOREIGN KEY (area_id) REFERENCES areas(id) ON DELETE SET NULL,
  FOREIGN KEY (type_id) REFERENCES room_types(id)
);

CREATE TABLE items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ma VARCHAR(20) UNIQUE,
  ten VARCHAR(150) NOT NULL,
  loai ENUM('hang','dich_vu') NOT NULL,
  nhom VARCHAR(100),
  gia_von INT NOT NULL DEFAULT 0,
  gia_ban INT NOT NULL DEFAULT 0,
  ton_kho INT NOT NULL DEFAULT 0,
  thoi_luong INT NOT NULL DEFAULT 0,
  active TINYINT NOT NULL DEFAULT 1
);

CREATE TABLE settings (
  k VARCHAR(50) PRIMARY KEY,
  v VARCHAR(100) NOT NULL
);

CREATE TABLE customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ma VARCHAR(20) UNIQUE,
  ten VARCHAR(150) NOT NULL,
  dien_thoai VARCHAR(20),
  email VARCHAR(100),
  dia_chi VARCHAR(255),
  gioi_tinh ENUM('nam','nu','khac') NOT NULL DEFAULT 'nam',
  ngay_sinh DATE NULL,
  quoc_tich VARCHAR(60) DEFAULT 'Việt Nam',
  loai_giay_to VARCHAR(30),
  cccd VARCHAR(30),
  ghi_chu VARCHAR(255),
  active TINYINT NOT NULL DEFAULT 1,
  INDEX idx_cust_phone (dien_thoai),
  INDEX idx_cust_cccd (cccd)
);

CREATE TABLE suppliers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ma VARCHAR(20) UNIQUE,
  ten VARCHAR(150) NOT NULL,
  dien_thoai VARCHAR(20),
  dia_chi VARCHAR(255),
  ghi_chu VARCHAR(255),
  active TINYINT NOT NULL DEFAULT 1
);

CREATE TABLE cash_types (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ten VARCHAR(100) NOT NULL,
  loai ENUM('thu','chi') NOT NULL,
  mo_ta VARCHAR(255),
  hach_toan TINYINT NOT NULL DEFAULT 1,
  active TINYINT NOT NULL DEFAULT 1
);

CREATE TABLE bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ma VARCHAR(20) UNIQUE,
  customer_id INT NOT NULL,
  room_id INT NOT NULL,
  hinh_thuc ENUM('ngay','dem','gio') NOT NULL DEFAULT 'ngay',
  vao DATETIME NOT NULL,
  vao_thuc DATETIME NULL,
  ra DATETIME NOT NULL,
  ra_thuc DATETIME NULL,
  gia_phong INT NOT NULL DEFAULT 0,
  phu_thu INT NOT NULL DEFAULT 0,
  giam_gia INT NOT NULL DEFAULT 0,
  ly_do_dieu_chinh VARCHAR(255) NULL,
  ghi_chu VARCHAR(255) NULL,
  trang_thai ENUM('da_dat','dang_o','da_tra','da_huy') NOT NULL DEFAULT 'da_dat',
  nguoi_tao INT NULL,
  tao_luc TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (customer_id) REFERENCES customers(id),
  FOREIGN KEY (room_id) REFERENCES rooms(id),
  FOREIGN KEY (nguoi_tao) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_bk_room_status (room_id, trang_thai, vao, ra)
);

CREATE TABLE cash_vouchers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ma VARCHAR(30) UNIQUE,
  thoi_gian DATETIME NOT NULL,
  loai ENUM('thu','chi') NOT NULL,
  type_id INT NULL,
  gia_tri INT NOT NULL,
  quy ENUM('tien_mat','ngan_hang') NOT NULL DEFAULT 'tien_mat',
  doi_tuong VARCHAR(150),
  ghi_chu VARCHAR(255),
  booking_id INT NULL,
  purchase_id INT NULL,
  nguoi_tao INT NULL,
  active TINYINT NOT NULL DEFAULT 1,
  FOREIGN KEY (type_id) REFERENCES cash_types(id) ON DELETE SET NULL,
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL,
  FOREIGN KEY (nguoi_tao) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_cv_time (thoi_gian, active)
);

CREATE TABLE booking_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  item_id INT NOT NULL,
  so_luong INT NOT NULL,
  don_gia INT NOT NULL,
  ghi_chu VARCHAR(255) NULL,
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  FOREIGN KEY (item_id) REFERENCES items(id)
);

CREATE TABLE stay_guests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NULL,
  room_id INT NULL,
  ho_ten VARCHAR(150) NOT NULL,
  gioi_tinh ENUM('nam','nu','khac') NOT NULL DEFAULT 'nam',
  ngay_sinh DATE NULL,
  quoc_tich VARCHAR(60) DEFAULT 'Việt Nam',
  dia_chi VARCHAR(255),
  loai_giay_to VARCHAR(30),
  so_giay_to VARCHAR(40),
  ly_do VARCHAR(150),
  vao DATETIME NULL,
  ra DATETIME NULL,
  ghi_chu VARCHAR(255),
  active TINYINT NOT NULL DEFAULT 1 COMMENT '1 = chưa khai báo, 0 = đã khai báo',
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL
);

CREATE TABLE purchases (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ma VARCHAR(20) UNIQUE,
  thoi_gian DATETIME NOT NULL,
  supplier_id INT NULL,
  tong INT NOT NULL DEFAULT 0,
  thanh_toan ENUM('chua','tien_mat','ngan_hang') NOT NULL DEFAULT 'chua',
  ghi_chu VARCHAR(255),
  nguoi_tao INT NULL,
  FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
  FOREIGN KEY (nguoi_tao) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE purchase_lines (
  id INT AUTO_INCREMENT PRIMARY KEY,
  purchase_id INT NOT NULL,
  item_id INT NOT NULL,
  so_luong INT NOT NULL,
  don_gia INT NOT NULL,
  FOREIGN KEY (purchase_id) REFERENCES purchases(id) ON DELETE CASCADE,
  FOREIGN KEY (item_id) REFERENCES items(id)
);

-- Dữ liệu mẫu
INSERT INTO areas (ten) VALUES ('Tầng 1'),('Tầng 2'),('Tầng 3');
INSERT INTO room_types (ma, ten, gia_gio, gia_ngay, gia_dem, phu_thu_som, phu_thu_muon, suc_chua) VALUES
('HP000001','Phòng Standard',100000,450000,380000,40000,40000,2),
('HP000002','Phòng Deluxe',150000,650000,550000,60000,60000,2),
('HP000003','Phòng Suite',250000,1100000,950000,100000,100000,4);

INSERT INTO rooms (ten, area_id, type_id)
SELECT CONCAT('Phòng ', a.id, '0', n.n), a.id, CASE WHEN n.n < 4 THEN 1 WHEN n.n < 6 THEN 2 ELSE 3 END
FROM areas a CROSS JOIN (SELECT 1 n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6) n;

INSERT INTO items (ma, ten, loai, nhom, gia_von, gia_ban, ton_kho) VALUES
('SP000001','Nước khoáng (Chai)','hang','Đồ uống',8000,15000,100),
('SP000002','Mì tôm (Hộp)','hang','Đồ ăn',12000,20000,80),
('SP000003','Bia lon (Lon)','hang','Đồ uống',14000,25000,60),
('SP000004','Giặt là (Lần)','dich_vu','Dịch vụ',20000,50000,0),
('SP000005','Đưa đón sân bay (Lượt)','dich_vu','Dịch vụ',150000,200000,0);

INSERT INTO settings VALUES
('ten_ks','Khách sạn Bearmin'),
('dia_chi_ks','123 Đường Trung Tâm, TP. Tuyên Quang'),
('sdt_ks','0901 234 567'),
('gio_qua','30'),
('dem_tu','22:00'),
('dem_den','11:00'),
('ngay_tu','14:00'),
('ngay_den','12:00'),
('ngay_qua','6');

INSERT INTO cash_types (ten, loai, hach_toan) VALUES
('Thu tiền phòng & dịch vụ','thu',1),
('Thu khác','thu',1),
('Hoàn cọc cho khách','chi',1),
('Chi tiền trả NCC','chi',1),
('Chi điện nước & vận hành','chi',1),
('Chi lương nhân viên','chi',1);

INSERT INTO customers (ma, ten, dien_thoai, gioi_tinh, loai_giay_to, cccd) VALUES
('KH000001','Nguyễn Minh Anh','0903111222','nu','CCCD','008299001234'),
('KH000002','Lê Thu Hà','0987555666','nu','CCCD','008295005678');

INSERT INTO suppliers (ma, ten, dien_thoai) VALUES ('NCC000001','Nhà phân phối Hoa Mai','0911222333');
