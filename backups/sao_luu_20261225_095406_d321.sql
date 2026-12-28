-- MariaDB dump 10.17  Distrib 10.4.11-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: quanlygiuongbenh
-- ------------------------------------------------------
-- Server version	10.4.11-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `benh_nhan`
--

DROP TABLE IF EXISTS `benh_nhan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `benh_nhan` (
  `MaBenhNhan` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `MaHoSo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `HoTen` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `NgaySinh` date NOT NULL,
  `GioiTinh` enum('NAM','NU','KHAC') COLLATE utf8mb4_unicode_ci NOT NULL,
  `CCCD` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Có thể NULL (ví dụ trẻ em chưa có CCCD)',
  `SoDienThoai` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `SoBHYT` varchar(25) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Số thẻ bảo hiểm y tế (nếu có)',
  `DiaChi` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `NgheNghiep` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `NguoiLienHe` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `SDTNguoiLienHe` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `DiaChiNguoiLienHe` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `GhiChu` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `NgayTao` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`MaBenhNhan`),
  UNIQUE KEY `uq_benhnhan_mahoso` (`MaHoSo`),
  UNIQUE KEY `uq_benhnhan_cccd` (`CCCD`),
  KEY `idx_benhnhan_hoten` (`HoTen`),
  KEY `idx_benhnhan_sdt` (`SoDienThoai`)
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `benh_nhan`
--

LOCK TABLES `benh_nhan` WRITE;
/*!40000 ALTER TABLE `benh_nhan` DISABLE KEYS */;
INSERT INTO `benh_nhan` VALUES (1,'HS000001','Nguyễn Văn An','1985-03-12','NAM','087085000001','0900000001',NULL,'TP. Cao Lãnh, Đồng Tháp','Nghề nông','Nguyễn Thị Hoa','0910000001','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(2,'HS000002','Trần Thị Bích','1990-07-25','NU','087090000002','0900000002',NULL,'TP. Cao Lãnh, Đồng Tháp','Giáo viên','Trần Văn Bình','0910000002','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(3,'HS000003','Lê Hoàng Cường','1978-11-02','NAM','087078000003','0900000003',NULL,'TP. Cao Lãnh, Đồng Tháp','Tài xế','Lê Thị Cúc','0910000003','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(4,'HS000004','Phạm Thị Dung','1995-05-18','NU','087095000004','0900000004',NULL,'TP. Cao Lãnh, Đồng Tháp','Nhân viên văn phòng','Phạm Văn Dũng','0910000004','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(5,'HS000005','Võ Minh Em','2019-09-09','NAM',NULL,NULL,NULL,'TP. Cao Lãnh, Đồng Tháp','Học sinh mầm non','Võ Văn Em','0910000005','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(6,'HS000006','Đặng Thị Phương','1992-01-30','NU','087092000006','0900000006',NULL,'TP. Cao Lãnh, Đồng Tháp','Buôn bán nhỏ','Đặng Văn Phát','0910000006','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(7,'HS000007','Huỳnh Văn Giang','1960-12-05','NAM','087060000007','0900000007',NULL,'TP. Cao Lãnh, Đồng Tháp','Đã nghỉ hưu','Huỳnh Thị Giao','0910000007','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(8,'HS000008','Bùi Quốc Hùng','1983-04-22','NAM','087083000008','0900000008',NULL,'TP. Cao Lãnh, Đồng Tháp','Công nhân','Bùi Thị Hằng','0910000008','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(9,'HS000009','Ngô Gia Hân','2021-02-14','NU',NULL,NULL,NULL,'TP. Cao Lãnh, Đồng Tháp','Chưa đi học','Ngô Văn Hải','0910000009','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(10,'HS000010','Lý Thị Kim','1998-08-08','NU','087098000010','0900000010',NULL,'TP. Cao Lãnh, Đồng Tháp','Sinh viên','Lý Văn Khoa','0910000010','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(11,'HS000011','Trương Bảo Long','2017-06-01','NAM',NULL,NULL,NULL,'TP. Cao Lãnh, Đồng Tháp','Học sinh tiểu học','Trương Thị Lan','0910000011','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(12,'HS000012','Mai Thị Mỹ','1970-10-10','NU','087070000012','0900000012',NULL,'TP. Cao Lãnh, Đồng Tháp','Nội trợ','Mai Văn Minh','0910000012','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(13,'HS000013','Phan Văn Nam','1988-03-03','NAM','087088000013','0900000013',NULL,'TP. Cao Lãnh, Đồng Tháp','Kỹ thuật viên','Phan Thị Nga','0910000013','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(14,'HS000014','Đỗ Thị Oanh','1999-09-19','NU','087099000014','0900000014',NULL,'TP. Cao Lãnh, Đồng Tháp','Nhân viên bán hàng','Đỗ Văn Ổn','0910000014','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(15,'HS000015','Châu Văn Phúc','1955-07-07','NAM','087055000015','0900000015',NULL,'TP. Cao Lãnh, Đồng Tháp','Đã nghỉ hưu','Châu Thị Phụng','0910000015','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(16,'HS000016','Thái Thị Cẩm Như','2005-07-18','NU','0873005089','0376379374','0963719g666883','Cần Thơ',NULL,NULL,NULL,NULL,NULL,'2026-10-12 05:42:01'),(17,'HS000017','Cao Minh Huy','2003-06-12','NAM','12345678900','1233470987','12234455','Đồng Tháp',NULL,NULL,NULL,NULL,NULL,'2026-10-12 07:45:24'),(18,'HS000018','Lê Thị Thu','2009-03-26','NU','098765345678','0987245689',NULL,'Cao  Lãnh',NULL,NULL,NULL,NULL,NULL,'2026-10-12 10:48:04'),(19,'HS000019','Lâm Trấn An','2020-04-03','NAM','234564378908','0982345678',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-12 10:49:14'),(20,'HS000020','Huỳnh Hào','1999-12-02','NAM','678904324567',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-12 10:50:25'),(21,'HS000021','Nguyễn Thị Thùy Dung','1994-11-23','NU','778906533234',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-12 10:51:48'),(22,'HS000022','Trần Minh Khôi','2022-01-20','NAM','123456789009',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-12 10:52:56'),(23,'HS000023','NHƯ','2020-06-11','NU',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-12 13:11:23'),(24,'HS000024','Lê Thị Cẩm Giang','2017-12-20','NU',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-13 20:29:03'),(25,'HS000025','Trần Minh Tú','1998-05-06','NAM',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-13 21:33:38'),(26,'HS000026','Cẩm Như','2001-07-05','NU',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-15 20:54:07'),(27,'HS000027','Thư','1997-06-10','NAM',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-16 14:59:03'),(28,'HS000028','Minh Thư','1998-02-10','NU',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-16 15:00:36'),(29,'HS000029','Mai Anh','2024-02-22','NU',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-11 09:09:23'),(30,'HS000030','Nguyễn Thị An','2017-02-16','NU',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-13 07:20:38'),(31,'HS000031','Thái sang','2026-07-01','NAM',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-16 08:55:43'),(32,'HS000032','Nguyễn b','2000-02-17','KHAC',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-18 14:38:42'),(33,'HS000033','Thái Thị Cẩm Như','2002-03-13','KHAC',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-17 20:02:33'),(34,'HS000034','Hoàng An','2020-02-08','NAM',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-17 21:06:58'),(35,'HS000035','Hồ Thanh Thủy','2025-01-02','NU',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-17 21:08:37'),(36,'HS000036','Nguyễn Kha Ly','2023-12-30','NU',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-17 21:10:11'),(37,'HS000037','Cao Thái Bảo','2023-11-03','NAM',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-17 22:53:03'),(38,'HS000038','Nguyễn Đăng Khoa','2017-10-14','NAM',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-17 23:12:17'),(39,'HS000039','Minh Thư','2025-11-17','NU',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-17 23:20:05');
/*!40000 ALTER TABLE `benh_nhan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tiep_nhan_noi_tru`
--

DROP TABLE IF EXISTS `tiep_nhan_noi_tru`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tiep_nhan_noi_tru` (
  `MaTiepNhan` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `MaBenhNhan` int(10) unsigned NOT NULL,
  `MaKhoa` int(10) unsigned NOT NULL,
  `NgayGioTiepNhan` datetime NOT NULL DEFAULT current_timestamp(),
  `NgayRa` datetime DEFAULT NULL,
  `LyDoNhapVien` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ChanDoanSoBo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `BacSiTiepNhan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `MucDoUuTien` enum('BINH_THUONG','UU_TIEN_CAO','CAP_CUU') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'BINH_THUONG',
  `TrangThai` enum('CHO_PHAN_GIUONG','DA_PHAN_GIUONG','DANG_DIEU_TRI','CHO_XUAT_VIEN','DA_XUAT_VIEN','HUY') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'CHO_PHAN_GIUONG',
  `GhiChu` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `CreatedAt` datetime NOT NULL DEFAULT current_timestamp(),
  `UpdatedAt` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `BenhNhanDangNoiTru` int(10) unsigned DEFAULT NULL COMMENT 'MaGiuong giường đang nằm (NULL = chưa có giường)',
  `LoaiXuatVien` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`MaTiepNhan`),
  UNIQUE KEY `uq_tiepnhan_ma_benhnhan` (`MaTiepNhan`,`MaBenhNhan`),
  KEY `idx_tiepnhan_giuong` (`BenhNhanDangNoiTru`),
  KEY `idx_tiepnhan_benhnhan` (`MaBenhNhan`),
  KEY `idx_tiepnhan_khoa` (`MaKhoa`),
  KEY `idx_tiepnhan_trangthai` (`TrangThai`),
  KEY `idx_tiepnhan_ngaygio` (`NgayGioTiepNhan`),
  KEY `fk_tn_loaixv` (`LoaiXuatVien`),
  CONSTRAINT `fk_tiepnhan_benhnhan` FOREIGN KEY (`MaBenhNhan`) REFERENCES `benh_nhan` (`MaBenhNhan`),
  CONSTRAINT `fk_tiepnhan_giuong` FOREIGN KEY (`BenhNhanDangNoiTru`) REFERENCES `giuong` (`MaGiuong`) ON DELETE SET NULL,
  CONSTRAINT `fk_tiepnhan_khoa` FOREIGN KEY (`MaKhoa`) REFERENCES `khoa` (`MaKhoa`),
  CONSTRAINT `fk_tn_loaixv` FOREIGN KEY (`LoaiXuatVien`) REFERENCES `loai_xuat_vien` (`MaLoaiXuatVien`)
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tiep_nhan_noi_tru`
--

LOCK TABLES `tiep_nhan_noi_tru` WRITE;
/*!40000 ALTER TABLE `tiep_nhan_noi_tru` DISABLE KEYS */;
INSERT INTO `tiep_nhan_noi_tru` VALUES (1,1,7,'2026-10-08 22:38:06','2026-10-12 08:13:00','Sốt cao, ho kéo dài','Viêm phổi','BS. Nguyễn Văn Hòa','BINH_THUONG','DA_XUAT_VIEN','Dữ liệu mẫu\n[Xuất viện] Chẩn đoán cuối: Viêm phổi | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.','2026-10-11 22:38:07','2026-10-12 13:14:11',NULL,'normal'),(2,2,6,'2026-10-09 22:38:06','2026-10-13 16:45:00','Đau thượng vị','Viêm dạ dày','BS. Nguyễn Văn Hòa','BINH_THUONG','DA_XUAT_VIEN','Dữ liệu mẫu\n[Xuất viện] Chẩn đoán cuối: Viêm dạ dày | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.\nChuyển giường từ G79 → G97. Lý do: Sắp xếp lại theo mức độ bệnh lý','2026-10-11 22:38:07','2026-11-16 08:01:20',NULL,'against'),(3,3,7,'2026-10-10 22:38:06','2026-12-11 02:30:10','Đau bụng hố chậu phải','Nghi viêm ruột thừa','BS. Trần Minh Khôi','BINH_THUONG','DA_XUAT_VIEN','Dữ liệu mẫu\nChuyển giường từ G96 → G74. Lý do: Cần chuyên khoa khác can thiệp\n[Xuất viện] Chẩn đoán cuối: Nghi viêm ruột thừa | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.\nChuyển giường từ G74 ','2026-10-11 22:38:07','2026-12-11 08:30:14',NULL,'normal'),(4,4,6,'2026-10-09 22:38:06','2026-11-11 02:34:00','Chuyển dạ','Thai 39 tuần','BS. Lê Thị Hạnh','BINH_THUONG','DA_XUAT_VIEN','Dữ liệu mẫu\nChuyển giường từ G32 → G75. Lý do: Sắp xếp lại theo mức độ bệnh lý\n[Xuất viện] Chẩn đoán cuối: Thai 39 tuần | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.\nChuyển giường từ G75 → G99.','2026-10-11 22:38:07','2026-11-16 08:02:06',NULL,'normal'),(5,5,6,'2026-10-09 22:38:06','2026-10-12 02:54:00','Sốt, ho','Viêm phế quản','BS. Phạm Thanh Tâm','BINH_THUONG','DA_XUAT_VIEN','Dữ liệu mẫu\nChuyển giường từ G54 → G23. Lý do: Cần chuyên khoa khác can thiệp\nChuyển giường từ G23 → G98. Lý do: Sắp xếp lại theo mức độ bệnh lý','2026-10-11 22:38:07','2026-11-16 08:01:51',54,NULL),(6,6,4,'2026-10-11 20:38:00','2026-11-16 02:10:00','Đau bụng thai kỳ','Theo dõi thai 34 tuần','BS. Lê Thị Hạnh','BINH_THUONG','DA_XUAT_VIEN','Dữ liệu mẫu\n[Xuất viện] Chẩn đoán cuối: Theo dõi thai 34 tuần | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.\n[Xuất viện] Chẩn đoán cuối: Theo dõi thai 34 tuần | Kết quả: Đỡ, giảm bệnh | Lời dặn:','2026-10-11 22:38:07','2026-11-16 08:10:32',NULL,'normal'),(7,7,7,'2026-10-01 22:38:06','2026-10-07 22:38:06','Tăng huyết áp','Tăng huyết áp độ 2','BS. Nguyễn Văn Hòa','BINH_THUONG','DA_XUAT_VIEN','Dữ liệu mẫu','2026-10-11 22:38:07','2026-10-11 22:38:07',78,NULL),(8,8,6,'2026-10-01 22:38:06','2026-10-05 22:38:06','Chấn thương cẳng tay','Gãy hai xương cẳng tay','BS. Trần Minh Khôi','BINH_THUONG','DA_XUAT_VIEN','Dữ liệu mẫu','2026-10-11 22:38:07','2026-10-11 22:38:07',92,NULL),(9,1,7,'2026-08-12 22:38:06','2026-08-17 22:38:06','Đau lưng','Thoái hóa cột sống','BS. Nguyễn Văn Hòa','BINH_THUONG','DA_XUAT_VIEN','Dữ liệu mẫu','2026-10-11 22:38:07','2026-10-11 22:38:07',74,NULL),(10,9,5,'2026-10-06 22:38:06',NULL,'Sốt','Sốt siêu vi','BS. Phạm Thanh Tâm','BINH_THUONG','HUY','Dữ liệu mẫu','2026-10-11 22:38:07','2026-10-11 22:38:07',NULL,NULL),(11,10,4,'2026-10-05 22:38:06','2026-10-09 22:38:06','Sinh mổ theo kế hoạch','Thai 38 tuần, vết mổ cũ','BS. Lê Thị Hạnh','BINH_THUONG','DA_XUAT_VIEN','Dữ liệu mẫu','2026-10-11 22:38:07','2026-10-11 22:38:07',26,NULL),(12,11,5,'2026-10-03 22:38:06','2026-10-10 22:38:06','Khó thở, ho','Viêm tiểu phế quản','BS. Phạm Thanh Tâm','BINH_THUONG','DA_XUAT_VIEN','Dữ liệu mẫu','2026-10-11 22:38:07','2026-10-11 22:38:07',49,NULL),(13,16,4,'2026-10-12 05:42:00','2026-11-16 02:11:00','thai34 tuần tuổi','dự kiến sanh ngày 15/10','Bác sĩ 1','BINH_THUONG','DA_XUAT_VIEN','\nChuyển giường từ G26 → G28. Lý do: Bệnh nhân yêu cầu đổi giường\n[Xuất viện] Chẩn đoán cuối: dự kiến sanh ngày 15/10 | Kết quả: Khỏi bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.\n[Xuất viện] Chẩn đoán cuối: dự kiế','2026-10-12 05:42:01','2026-11-16 08:11:10',NULL,'normal'),(14,17,7,'2026-10-12 07:45:00','2026-10-12 06:20:00',NULL,'cần theo dõi','Bác sĩ 1','BINH_THUONG','DA_XUAT_VIEN','\n[Xuất viện] Chẩn đoán cuối: cần theo dõi | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.','2026-10-12 07:45:24','2026-10-12 11:21:11',NULL,'normal'),(15,18,3,'2026-10-12 10:48:00','2026-11-16 02:10:00',NULL,'cần theo dõi thêm','Bác sĩ 1','BINH_THUONG','DA_XUAT_VIEN','\n[Xuất viện] Chẩn đoán cuối: cần theo dõi thêm | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.\n[Xuất viện] Chẩn đoán cuối: cần theo dõi thêm | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuầ','2026-10-12 10:48:04','2026-11-16 08:11:01',NULL,'normal'),(16,19,1,'2026-10-12 10:52:00','2026-11-16 02:10:00',NULL,'nguy kịch hô mê','Bác sĩ 1','CAP_CUU','DA_XUAT_VIEN','\n[Xuất viện] Chẩn đoán cuối: nguy kịch hô mê | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.\n[Xuất viện] Chẩn đoán cuối: nguy kịch hô mê | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. U','2026-10-12 10:49:14','2026-11-16 08:10:57',NULL,'normal'),(17,20,2,'2026-10-12 10:48:00','2026-12-11 02:29:45',NULL,'thở khò khè không thở sâu',NULL,'BINH_THUONG','DA_XUAT_VIEN','\n[Xuất viện] Chẩn đoán cuối: thở khò khè không thở sâu | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.\nChuyển giường từ G1 → G112. Lý do: Sắp xếp lại theo mức độ bệnh lý\n[Xuất viện] Chẩn đoán cuố','2026-10-12 10:50:25','2026-12-11 08:30:04',NULL,'normal'),(18,21,7,'2026-10-12 10:48:00','2026-11-16 02:10:00',NULL,'viêm ruột thừa',NULL,'BINH_THUONG','DA_XUAT_VIEN','\nChuyển giường từ G92 → G76. Lý do: Cần chuyên khoa khác can thiệp\n[Xuất viện] Chẩn đoán cuối: viêm ruột thừa | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.\n[Xuất viện] Chẩn đoán cuối: viêm ruột','2026-10-12 10:51:48','2026-11-16 08:10:47',NULL,'normal'),(19,22,5,'2026-10-12 10:48:00','2026-11-16 02:10:00',NULL,'Sốt cao đỗ mồ hôi lạnh',NULL,'BINH_THUONG','DA_XUAT_VIEN','\n[Xuất viện] Chẩn đoán cuối: Sốt cao đỗ mồ hôi lạnh | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.\n[Xuất viện] Chẩn đoán cuối: Sốt cao đỗ mồ hôi lạnh | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám','2026-10-12 10:52:56','2026-11-16 08:10:40',NULL,'normal'),(20,23,6,'2026-10-12 13:11:00','2026-11-16 02:10:00',NULL,'SỐT CAO','Bác sĩ 1','BINH_THUONG','DA_XUAT_VIEN','\nChuyển giường từ G50 → G51. Lý do: Sắp xếp lại theo mức độ bệnh lý\nChuyển giường từ G51 → G93. Lý do: Sắp xếp lại theo mức độ bệnh lý\nChuyển giường từ G93 → G94. Lý do: Sắp xếp lại theo mức độ bệnh lý\n[Xuất viện] Chẩn đoán cuối: SỐT CAO | Kết quả: Đỡ, gi','2026-10-12 13:11:23','2026-11-16 08:10:52',NULL,'normal'),(21,24,7,'2026-10-13 20:29:00','2026-11-16 02:11:00',NULL,'cần quan sát thêm','Bác sĩ 1','BINH_THUONG','DA_XUAT_VIEN','\n[Xuất viện] Chẩn đoán cuối: cần quan sát thêm | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.\n[Xuất viện] Chẩn đoán cuối: cần quan sát thêm | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuầ','2026-10-13 20:29:03','2026-11-16 08:11:13',NULL,'normal'),(22,25,7,'2026-10-13 21:33:00','2026-12-11 02:26:00',NULL,'Cần theo dõi thêm','Bác sĩ 1','BINH_THUONG','DA_XUAT_VIEN','\n[Xuất viện] Chẩn đoán cuối: Cần theo dõi thêm | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.\n[Xuất viện] Chẩn đoán cuối: Cần theo dõi thêm | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuầ','2026-10-13 21:33:38','2026-12-11 08:26:38',NULL,'normal'),(23,26,4,'2026-10-15 20:54:00','2026-11-16 02:11:00',NULL,'dự kiến sanh vào ngày mai','bác sĩ 4','BINH_THUONG','DA_XUAT_VIEN','\n[Xuất viện] Chẩn đoán cuối: dự kiến sanh vào ngày mai | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.\n[Xuất viện] Chẩn đoán cuối: dự kiến sanh vào ngày mai | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tá','2026-10-15 20:54:07','2026-11-16 08:11:05',NULL,'normal'),(24,27,4,'2026-10-16 09:59:00','2026-11-11 02:35:00',NULL,'dự kiến sanh','bác sĩ 4','BINH_THUONG','DA_XUAT_VIEN','\n[Xuất viện] Chẩn đoán cuối: dự kiến sanh | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.','2026-10-16 14:59:03','2026-11-11 08:35:34',NULL,'normal'),(25,28,6,'2026-10-16 15:00:00','2026-11-16 02:11:00',NULL,'dự kiến sanh','bác sĩ 4','BINH_THUONG','DA_XUAT_VIEN','\nChuyển giường từ G39 → G95. Lý do: Sắp xếp lại theo mức độ bệnh lý\n[Xuất viện] Chẩn đoán cuối: dự kiến sanh | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.\n[Xuất viện] Chẩn đoán cuối: dự kiến sa','2026-10-16 15:00:36','2026-11-16 08:11:18',NULL,'normal'),(26,29,5,'2026-11-11 09:09:00','2026-11-20 15:11:00',NULL,'sốt cao',NULL,'BINH_THUONG','DA_XUAT_VIEN','\n[Xuất viện] Chẩn đoán cuối: sốt cao | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.','2026-11-11 09:09:23','2026-12-17 21:11:24',NULL,'normal'),(27,30,5,'2026-11-13 07:20:00','2026-12-11 02:30:04',NULL,'Nổi bề đai','bác sĩ 5','BINH_THUONG','DA_XUAT_VIEN','\n[Xuất viện] Chẩn đoán cuối: Nổi bề đai | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.','2026-11-13 07:20:38','2026-12-11 08:30:10',NULL,'normal'),(28,31,5,'2026-11-16 08:55:00','2026-12-01 15:11:24',NULL,'Sốt cao khó thở',NULL,'BINH_THUONG','DA_XUAT_VIEN','\n[Xuất viện] Chẩn đoán cuối: Sốt cao khó thở | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.','2026-11-16 08:55:43','2026-12-17 21:11:35',NULL,'normal'),(29,32,4,'2026-12-24 14:37:00',NULL,NULL,'dự kiến sanh',NULL,'BINH_THUONG','DANG_DIEU_TRI','\nChuyển giường từ G26 → G93. Lý do: Sắp xếp lại theo mức độ bệnh lý\nChuyển khoa từ K6 → K4 (chờ gán giường). Lý do: Sắp xếp lại theo mức độ bệnh lý','2026-11-18 14:38:42','2026-12-24 20:37:08',27,NULL),(30,33,4,'2026-12-17 14:02:00','2026-12-17 14:30:48',NULL,'Dự kiến dự sinh ngày 18','bác sĩ 4','BINH_THUONG','DA_XUAT_VIEN','\n[Xuất viện] Chẩn đoán cuối: Dự kiến dự sinh ngày 18 | Kết quả: Khỏi bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.','2026-12-17 20:02:33','2026-12-17 20:31:39',NULL,'normal'),(31,34,5,'2026-12-08 21:06:00','2026-12-17 23:17:37',NULL,'Sốt cao',NULL,'BINH_THUONG','DA_XUAT_VIEN','\n[Xuất viện] Chẩn đoán cuối: Sốt cao | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.','2026-12-17 21:06:58','2026-12-17 23:17:45',NULL,'normal'),(32,35,5,'2026-11-18 21:10:00','2026-12-17 23:17:45',NULL,'Phát bang',NULL,'BINH_THUONG','DA_XUAT_VIEN','\n[Xuất viện] Chẩn đoán cuối: Phát bang | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.','2026-12-17 21:08:37','2026-12-17 23:17:52',NULL,'normal'),(33,36,5,'2026-12-07 21:10:00','2026-12-17 23:18:18',NULL,'Sốt cao',NULL,'BINH_THUONG','DA_XUAT_VIEN','\n[Xuất viện] Chẩn đoán cuối: Sốt cao | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.','2026-12-17 21:10:11','2026-12-17 23:18:23',NULL,'against'),(34,37,5,'2026-12-14 22:53:00','2026-12-17 17:15:31',NULL,'sốt cao',NULL,'BINH_THUONG','DA_XUAT_VIEN','\n[Xuất viện] Chẩn đoán cuối: sốt cao | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.','2026-12-17 22:53:03','2026-12-17 23:17:37',NULL,'normal'),(35,38,7,'2026-12-01 23:12:00',NULL,NULL,'sốt cao',NULL,'BINH_THUONG','CHO_PHAN_GIUONG','\nChuyển khoa từ K5 → K7 (chờ gán giường). Lý do: Sắp xếp lại theo mức độ bệnh lý','2026-12-17 23:12:17','2026-12-17 23:15:12',NULL,NULL),(36,39,5,'2026-12-17 23:20:00','2026-12-17 23:23:43',NULL,'sốt cao',NULL,'BINH_THUONG','DA_XUAT_VIEN','\n[Xuất viện] Chẩn đoán cuối: sốt cao | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.','2026-12-17 23:20:05','2026-12-17 23:23:50',66,'normal');
/*!40000 ALTER TABLE `tiep_nhan_noi_tru` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `giuong`
--

DROP TABLE IF EXISTS `giuong`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `giuong` (
  `MaGiuong` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `MaPhong` int(10) unsigned NOT NULL,
  `SoGiuong` tinyint(3) unsigned NOT NULL,
  `TrangThai` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'TRONG',
  `ViTri` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `MoTa` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`MaGiuong`),
  UNIQUE KEY `uq_giuong_phong_so` (`MaPhong`,`SoGiuong`),
  KEY `idx_giuong_trangthai` (`TrangThai`),
  CONSTRAINT `fk_giuong_phong` FOREIGN KEY (`MaPhong`) REFERENCES `phong` (`MaPhong`),
  CONSTRAINT `fk_giuong_trangthai` FOREIGN KEY (`TrangThai`) REFERENCES `trang_thai_giuong` (`MaTrangThai`),
  CONSTRAINT `chk_giuong_so` CHECK (`SoGiuong` between 1 and 99)
) ENGINE=InnoDB AUTO_INCREMENT=113 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `giuong`
--

LOCK TABLES `giuong` WRITE;
/*!40000 ALTER TABLE `giuong` DISABLE KEYS */;
INSERT INTO `giuong` VALUES (1,1,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(2,2,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(3,3,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(4,4,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(5,5,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(6,6,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(7,7,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(8,8,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(9,9,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(10,10,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(11,11,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(12,12,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(13,13,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(14,14,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(15,15,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(16,16,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(22,22,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(23,22,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(24,22,3,'TRONG','Vị trí số 3 trong phòng','Dữ liệu mẫu'),(25,22,4,'TRONG','Vị trí số 4 trong phòng','Dữ liệu mẫu'),(26,23,1,'VỆ SINH','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(27,23,2,'DANG_DIEU_TRI','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(28,23,3,'TRONG','Vị trí số 3 trong phòng','Dữ liệu mẫu'),(29,23,4,'TRONG','Vị trí số 4 trong phòng','Dữ liệu mẫu'),(30,24,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(31,24,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(32,25,1,'VỆ SINH','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(33,25,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(34,25,3,'TRONG','Vị trí số 3 trong phòng','Dữ liệu mẫu'),(35,25,4,'TRONG','Vị trí số 4 trong phòng','Dữ liệu mẫu'),(36,26,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(37,26,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(38,27,1,'VỆ SINH','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(39,28,1,'VỆ SINH','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(40,29,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu: giường đang bảo trì'),(41,29,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(42,29,3,'TRONG','Vị trí số 3 trong phòng','Dữ liệu mẫu'),(43,29,4,'TRONG','Vị trí số 4 trong phòng','Dữ liệu mẫu'),(44,30,1,'VỆ SINH','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(45,30,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(46,31,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(47,31,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(48,32,1,'VỆ SINH','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(49,32,2,'VỆ SINH','Vị trí số 2 trong phòng','Dữ liệu mẫu: giường đang vệ sinh'),(50,32,3,'VỆ SINH','Vị trí số 3 trong phòng','Dữ liệu mẫu'),(51,32,4,'VỆ SINH','Vị trí số 4 trong phòng','Dữ liệu mẫu'),(52,32,5,'VỆ SINH','Vị trí số 5 trong phòng','Dữ liệu mẫu'),(53,32,6,'VỆ SINH','Vị trí số 6 trong phòng','Dữ liệu mẫu'),(54,33,1,'VỆ SINH','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(55,33,2,'VỆ SINH','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(56,33,3,'VỆ SINH','Vị trí số 3 trong phòng','Dữ liệu mẫu'),(57,33,4,'TRONG','Vị trí số 4 trong phòng','Dữ liệu mẫu'),(58,34,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(59,34,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(60,34,3,'TRONG','Vị trí số 3 trong phòng','Dữ liệu mẫu'),(61,34,4,'TRONG','Vị trí số 4 trong phòng','Dữ liệu mẫu'),(62,35,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(63,35,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(64,36,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(65,36,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(66,37,1,'VỆ SINH','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(67,37,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(68,37,3,'TRONG','Vị trí số 3 trong phòng','Dữ liệu mẫu'),(69,37,4,'BAO_TRI','Vị trí số 4 trong phòng','Dữ liệu mẫu'),(70,38,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(71,38,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(72,39,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(73,40,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(74,41,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(75,41,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(76,41,3,'TRONG','Vị trí số 3 trong phòng','Dữ liệu mẫu'),(77,41,4,'VỆ SINH','Vị trí số 4 trong phòng','Dữ liệu mẫu'),(78,42,1,'VỆ SINH','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(79,42,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(80,43,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(81,43,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(82,44,1,'VỆ SINH','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(83,44,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(84,45,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(85,45,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(86,46,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(87,46,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(88,47,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(89,48,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(90,49,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(91,50,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(92,51,1,'VỆ SINH','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(93,51,2,'VỆ SINH','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(94,51,3,'TRONG','Vị trí số 3 trong phòng','Dữ liệu mẫu'),(95,51,4,'TRONG','Vị trí số 4 trong phòng','Dữ liệu mẫu'),(96,52,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(97,52,2,'DANG_DIEU_TRI','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(98,53,1,'DANG_DIEU_TRI','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(99,53,2,'DANG_DIEU_TRI','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(100,54,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(101,54,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(102,55,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(103,55,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(104,56,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(105,57,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(106,58,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(107,59,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(108,59,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(109,60,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(110,61,2,'TRONG',NULL,NULL),(112,1,2,'TRONG',NULL,NULL);
/*!40000 ALTER TABLE `giuong` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `phan_giuong`
--

DROP TABLE IF EXISTS `phan_giuong`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phan_giuong` (
  `MaPhanGiuong` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `MaTiepNhan` int(10) unsigned NOT NULL,
  `MaBenhNhan` int(10) unsigned NOT NULL,
  `MaGiuong` int(10) unsigned NOT NULL,
  `ThoiGianNhanGiuong` datetime NOT NULL DEFAULT current_timestamp(),
  `ThoiGianTraGiuong` datetime DEFAULT NULL,
  `TrangThai` enum('DANG_SU_DUNG','DA_TRA','DA_HUY') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'DANG_SU_DUNG',
  `NguoiThucHien` int(10) unsigned DEFAULT NULL,
  `NguoiTraGiuong` int(10) unsigned DEFAULT NULL COMMENT 'Tài khoản thực hiện trả/hủy giường',
  `GhiChu` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `CreatedAt` datetime NOT NULL DEFAULT current_timestamp(),
  `UpdatedAt` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `GiuongDangDung` int(10) unsigned GENERATED ALWAYS AS (if(`TrangThai` = 'DANG_SU_DUNG',`MaGiuong`,NULL)) STORED,
  `BenhNhanDangDung` int(10) unsigned GENERATED ALWAYS AS (if(`TrangThai` = 'DANG_SU_DUNG',`MaBenhNhan`,NULL)) STORED,
  PRIMARY KEY (`MaPhanGiuong`),
  UNIQUE KEY `uq_pg_giuong_dang_dung` (`GiuongDangDung`),
  UNIQUE KEY `uq_pg_benhnhan_dang_dung` (`BenhNhanDangDung`),
  KEY `idx_pg_tiepnhan` (`MaTiepNhan`,`MaBenhNhan`),
  KEY `idx_pg_benhnhan` (`MaBenhNhan`),
  KEY `idx_pg_giuong` (`MaGiuong`),
  KEY `idx_pg_trangthai` (`TrangThai`),
  KEY `idx_pg_thoigian` (`ThoiGianNhanGiuong`),
  KEY `fk_pg_nguoitra` (`NguoiTraGiuong`),
  KEY `fk_pg_nguoithuchien` (`NguoiThucHien`),
  CONSTRAINT `fk_pg_giuong` FOREIGN KEY (`MaGiuong`) REFERENCES `giuong` (`MaGiuong`),
  CONSTRAINT `fk_pg_nguoithuchien` FOREIGN KEY (`NguoiThucHien`) REFERENCES `tai_khoan` (`MaTaiKhoan`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_pg_nguoitra` FOREIGN KEY (`NguoiTraGiuong`) REFERENCES `tai_khoan` (`MaTaiKhoan`),
  CONSTRAINT `fk_pg_tiepnhan` FOREIGN KEY (`MaTiepNhan`, `MaBenhNhan`) REFERENCES `tiep_nhan_noi_tru` (`MaTiepNhan`, `MaBenhNhan`),
  CONSTRAINT `chk_pg_thoigian` CHECK (`TrangThai` = 'DANG_SU_DUNG' and `ThoiGianTraGiuong` is null or `TrangThai` <> 'DANG_SU_DUNG' and `ThoiGianTraGiuong` is not null and `ThoiGianTraGiuong` >= `ThoiGianNhanGiuong`)
) ENGINE=InnoDB AUTO_INCREMENT=50 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phan_giuong`
--

LOCK TABLES `phan_giuong` WRITE;
/*!40000 ALTER TABLE `phan_giuong` DISABLE KEYS */;
INSERT INTO `phan_giuong` VALUES (1,1,1,78,'2026-10-08 23:08:06','2026-11-16 01:54:41','DA_TRA',NULL,1,'Đang nằm điều trị','2026-10-11 22:38:07','2026-11-16 07:54:52',NULL,NULL),(2,2,2,79,'2026-10-09 23:08:06','2026-11-16 02:01:07','DA_TRA',NULL,1,'Đang nằm điều trị','2026-10-11 22:38:07','2026-11-16 08:01:20',NULL,NULL),(3,3,3,96,'2026-10-10 23:08:06','2026-10-12 02:28:00','DA_TRA',NULL,1,'Chờ phẫu thuật','2026-10-11 22:38:07','2026-10-15 23:18:13',NULL,NULL),(4,4,4,32,'2026-10-09 23:08:06','2026-10-15 15:56:39','DA_TRA',1,NULL,'Đang nằm điều trị','2026-10-11 22:38:07','2026-10-15 22:50:45',NULL,NULL),(5,5,5,54,'2026-10-09 23:08:06','2026-10-12 02:41:00','DA_TRA',NULL,1,'Đang nằm điều trị','2026-10-11 22:38:07','2026-10-15 23:18:13',NULL,NULL),(6,7,7,78,'2026-10-01 23:08:06','2026-10-07 22:38:06','DA_TRA',NULL,NULL,'Xuất viện','2026-10-11 22:38:07','2026-10-15 23:18:13',NULL,NULL),(7,8,8,92,'2026-10-01 23:08:06','2026-10-05 22:38:06','DA_TRA',NULL,NULL,'Xuất viện','2026-10-11 22:38:07','2026-10-15 23:18:13',NULL,NULL),(8,9,1,74,'2026-08-12 23:08:06','2026-08-17 22:38:06','DA_TRA',NULL,NULL,'Xuất viện','2026-10-11 22:38:07','2026-10-15 23:18:13',NULL,NULL),(9,11,10,30,'2026-10-05 22:48:06','2026-10-05 22:58:06','DA_HUY',NULL,NULL,'Phân nhầm giường, đã hủy','2026-10-11 22:38:07','2026-10-15 23:18:13',NULL,NULL),(10,11,10,26,'2026-10-05 23:08:06','2026-10-09 22:38:06','DA_TRA',NULL,NULL,'Xuất viện','2026-10-11 22:38:07','2026-10-15 23:18:13',NULL,NULL),(11,12,11,48,'2026-10-03 23:08:06','2026-10-06 22:38:06','DA_TRA',NULL,NULL,'Đổi giường theo yêu cầu','2026-10-11 22:38:07','2026-10-15 23:18:13',NULL,NULL),(12,12,11,49,'2026-10-06 22:38:06','2026-10-10 22:38:06','DA_TRA',NULL,NULL,'Xuất viện','2026-10-11 22:38:07','2026-10-15 23:18:13',NULL,NULL),(13,13,16,26,'2026-10-12 05:42:30','2026-10-15 15:55:28','DA_TRA',1,NULL,NULL,'2026-10-12 05:42:30','2026-10-15 22:50:45',NULL,NULL),(14,6,6,27,'2026-10-12 05:46:33','2026-11-16 02:10:00','DA_TRA',1,1,NULL,'2026-10-12 05:46:33','2026-11-16 08:10:32',NULL,NULL),(15,3,3,74,'2026-10-12 02:28:00','2026-11-16 01:54:41','DA_TRA',1,1,'Chuyển giường từ G96 → G74. Lý do: Cần chuyên khoa khác can thiệp','2026-10-12 07:41:19','2026-11-16 07:54:52',NULL,NULL),(16,5,5,23,'2026-10-12 02:41:00','2026-11-16 02:01:34','DA_TRA',1,1,'Chuyển giường từ G54 → G23. Lý do: Cần chuyên khoa khác can thiệp','2026-10-12 07:41:55','2026-11-16 08:01:51',NULL,NULL),(17,16,19,24,'2026-10-12 10:53:25','2026-11-16 02:10:00','DA_TRA',1,1,NULL,'2026-10-12 10:53:25','2026-11-16 08:10:57',NULL,NULL),(18,14,17,75,'2026-10-12 10:53:34','2026-10-15 15:56:39','DA_TRA',1,NULL,NULL,'2026-10-12 10:53:34','2026-10-15 22:50:45',NULL,NULL),(19,17,20,1,'2026-10-12 10:54:10','2026-11-16 02:07:15','DA_TRA',1,1,NULL,'2026-10-12 10:54:10','2026-11-16 08:07:22',NULL,NULL),(20,19,22,48,'2026-10-12 10:54:17','2026-11-16 02:10:00','DA_TRA',1,1,NULL,'2026-10-12 10:54:17','2026-11-16 08:10:40',NULL,NULL),(21,18,21,92,'2026-10-12 10:54:23','2026-10-14 09:08:43','DA_TRA',1,NULL,NULL,'2026-10-12 10:54:23','2026-10-15 22:51:05',NULL,NULL),(22,15,18,110,'2026-10-12 10:56:19','2026-11-16 02:10:00','DA_TRA',1,1,NULL,'2026-10-12 10:56:19','2026-11-16 08:11:01',NULL,NULL),(23,20,23,50,'2026-10-12 13:11:35','2026-10-12 13:11:36','DA_TRA',1,1,NULL,'2026-10-12 13:11:35','2026-10-12 13:21:07',NULL,NULL),(24,20,23,51,'2026-10-12 13:11:36','2026-10-12 13:11:37','DA_TRA',1,1,'Chuyển giường từ G50 → G51. Lý do: Sắp xếp lại theo mức độ bệnh lý','2026-10-12 13:21:07','2026-10-12 13:21:21',NULL,NULL),(25,20,23,93,'2026-10-12 13:11:37','2026-10-14 09:07:46','DA_TRA',1,NULL,'Chuyển giường từ G51 → G93. Lý do: Sắp xếp lại theo mức độ bệnh lý','2026-10-12 13:21:21','2026-10-15 22:51:05',NULL,NULL),(26,21,24,82,'2026-10-13 20:29:28','2026-11-16 02:11:00','DA_TRA',NULL,1,NULL,'2026-10-13 20:29:28','2026-11-16 08:11:13',NULL,NULL),(27,20,23,94,'2026-10-14 09:07:46','2026-11-16 02:10:00','DA_TRA',NULL,1,'Chuyển giường từ G93 → G94. Lý do: Sắp xếp lại theo mức độ bệnh lý','2026-10-14 14:08:03','2026-11-16 08:10:52',NULL,NULL),(28,18,21,76,'2026-10-14 09:08:43','2026-11-16 02:10:00','DA_TRA',NULL,1,'Chuyển giường từ G92 → G76. Lý do: Cần chuyên khoa khác can thiệp','2026-10-14 14:09:45','2026-11-16 08:10:47',NULL,NULL),(29,23,26,38,'2026-10-15 20:55:17','2026-11-16 02:11:00','DA_TRA',NULL,1,NULL,'2026-10-15 20:55:17','2026-11-16 08:11:05',NULL,NULL),(30,13,16,28,'2026-10-15 15:55:28','2026-11-16 02:11:00','DA_TRA',NULL,1,'Chuyển giường từ G26 → G28. Lý do: Bệnh nhân yêu cầu đổi giường','2026-10-15 20:56:39','2026-11-16 08:11:10',NULL,NULL),(31,4,4,75,'2026-10-15 15:56:39','2026-11-16 02:01:51','DA_TRA',NULL,1,'Chuyển giường từ G32 → G75. Lý do: Sắp xếp lại theo mức độ bệnh lý','2026-10-15 20:57:17','2026-11-16 08:02:06',NULL,NULL),(32,25,28,39,'2026-10-16 15:00:50','2026-10-16 15:00:51','DA_TRA',22,22,NULL,'2026-10-16 15:00:50','2026-10-16 15:01:30',NULL,NULL),(33,25,28,95,'2026-10-16 15:00:51','2026-11-16 02:11:00','DA_TRA',22,1,'Chuyển giường từ G39 → G95. Lý do: Sắp xếp lại theo mức độ bệnh lý','2026-10-16 15:01:30','2026-11-16 08:11:18',NULL,NULL),(34,22,25,77,'2026-11-11 08:33:54','2026-12-11 02:26:00','DA_TRA',1,1,NULL,'2026-11-11 08:33:54','2026-12-11 08:26:38',NULL,NULL),(35,27,30,52,'2026-11-13 07:20:45','2026-12-11 02:30:04','DA_TRA',23,1,NULL,'2026-11-13 07:20:45','2026-12-11 08:30:10',NULL,NULL),(36,26,29,49,'2026-11-16 07:40:55','2026-11-20 15:11:00','DA_TRA',1,23,NULL,'2026-11-16 07:40:55','2026-12-17 21:11:24',NULL,NULL),(37,3,3,78,'2026-11-16 01:54:41','2026-12-11 02:30:10','DA_TRA',1,1,'Chuyển giường từ G74 → G78. Lý do: Sắp xếp lại theo mức độ bệnh lý','2026-11-16 07:54:52','2026-12-11 08:30:14',NULL,NULL),(38,2,2,97,'2026-11-16 02:01:07',NULL,'DANG_SU_DUNG',1,NULL,'Chuyển giường từ G79 → G97. Lý do: Sắp xếp lại theo mức độ bệnh lý','2026-11-16 08:01:20','2026-11-16 08:01:20',97,2),(39,5,5,98,'2026-11-16 02:01:34',NULL,'DANG_SU_DUNG',1,NULL,'Chuyển giường từ G23 → G98. Lý do: Sắp xếp lại theo mức độ bệnh lý','2026-11-16 08:01:51','2026-11-16 08:01:51',98,5),(40,4,4,99,'2026-11-16 02:01:51',NULL,'DANG_SU_DUNG',1,NULL,'Chuyển giường từ G75 → G99. Lý do: Sắp xếp lại theo mức độ bệnh lý','2026-11-16 08:02:06','2026-11-16 08:02:06',99,4),(41,17,20,112,'2026-11-16 02:07:15','2026-12-11 02:29:45','DA_TRA',1,1,'Chuyển giường từ G1 → G112. Lý do: Sắp xếp lại theo mức độ bệnh lý','2026-11-16 08:07:22','2026-12-11 08:30:04',NULL,NULL),(42,28,31,48,'2026-11-25 08:36:04','2026-12-01 15:11:24','DA_TRA',30,23,NULL,'2026-11-25 08:36:04','2026-12-17 21:11:35',NULL,NULL),(43,29,32,93,'2026-12-17 14:04:09','2026-12-17 14:23:29','DA_TRA',22,NULL,'Chuyển giường từ G26 → G93. Lý do: Sắp xếp lại theo mức độ bệnh lý','2026-12-17 20:05:33','2026-12-17 21:04:41',NULL,NULL),(44,31,34,50,'2026-12-17 21:07:48','2026-12-17 23:17:37','DA_TRA',23,23,NULL,'2026-12-17 21:07:48','2026-12-17 23:17:45',NULL,NULL),(45,32,35,55,'2026-12-17 21:10:43','2026-12-17 23:17:45','DA_TRA',23,23,NULL,'2026-12-17 21:10:43','2026-12-17 23:17:52',NULL,NULL),(46,33,36,51,'2026-12-17 21:10:57','2026-12-17 23:18:18','DA_TRA',23,23,NULL,'2026-12-17 21:10:57','2026-12-17 23:18:23',NULL,NULL),(47,34,37,53,'2026-12-17 22:53:26','2026-12-17 22:53:26','DA_TRA',23,23,NULL,'2026-12-17 22:53:26','2026-12-17 23:17:37',NULL,NULL),(48,35,38,56,'2026-12-17 23:12:29','2026-12-17 23:12:30','DA_TRA',23,23,NULL,'2026-12-17 23:12:29','2026-12-17 23:15:12',NULL,NULL),(49,36,39,66,'2026-12-17 23:20:19','2026-12-17 23:23:43','DA_TRA',23,23,NULL,'2026-12-17 23:20:19','2026-12-17 23:23:50',NULL,NULL);
/*!40000 ALTER TABLE `phan_giuong` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_PHAN_GIUONG_BI BEFORE INSERT ON PHAN_GIUONG
FOR EACH ROW
BEGIN
  IF NEW.TrangThai <> 'DA_HUY' THEN
    IF EXISTS (SELECT 1 FROM PHAN_GIUONG x
                WHERE x.MaGiuong = NEW.MaGiuong AND x.TrangThai <> 'DA_HUY'
                  AND x.ThoiGianNhanGiuong < IFNULL(NEW.ThoiGianTraGiuong, '9999-12-31 23:59:59')
                  AND IFNULL(x.ThoiGianTraGiuong, '9999-12-31 23:59:59') > NEW.ThoiGianNhanGiuong) THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Giường đã có lượt sử dụng trùng khoảng thời gian này';
    END IF;
    IF EXISTS (SELECT 1 FROM PHAN_GIUONG x
                WHERE x.MaBenhNhan = NEW.MaBenhNhan AND x.TrangThai <> 'DA_HUY'
                  AND x.ThoiGianNhanGiuong < IFNULL(NEW.ThoiGianTraGiuong, '9999-12-31 23:59:59')
                  AND IFNULL(x.ThoiGianTraGiuong, '9999-12-31 23:59:59') > NEW.ThoiGianNhanGiuong) THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Bệnh nhân đã nằm giường khác trong khoảng thời gian này';
    END IF;
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_PHAN_GIUONG_BD BEFORE DELETE ON PHAN_GIUONG
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Không được xóa lịch sử phân giường (hãy dùng trạng thái DA_HUY)';
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `trang_thai_giuong`
--

DROP TABLE IF EXISTS `trang_thai_giuong`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trang_thai_giuong` (
  `MaTrangThai` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `TenTrangThai` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ChoPhepPhanGiuong` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = có thể phân bệnh nhân vào giường ở trạng thái này',
  `MoTa` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`MaTrangThai`),
  UNIQUE KEY `uq_ttg_ten` (`TenTrangThai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `trang_thai_giuong`
--

LOCK TABLES `trang_thai_giuong` WRITE;
/*!40000 ALTER TABLE `trang_thai_giuong` DISABLE KEYS */;
INSERT INTO `trang_thai_giuong` VALUES ('BAO_TRI','Bảo trì',0,'Giường đang sửa chữa, bảo trì, tạm ngưng sử dụng'),('CHO_VE_SINH','Chờ vệ sinh',0,'Giường chờ dọn dẹp (code PHP vẫn đếm chung nhóm với Vệ sinh)'),('DANG_DIEU_TRI','Đang điều trị',0,'Giường đang có bệnh nhân nằm điều trị'),('HONG','Hỏng',0,'Giường hỏng (code PHP đếm chung nhóm với Bảo trì)'),('TRONG','Trống',1,'Giường sẵn sàng để phân cho bệnh nhân'),('VỆ SINH','Vệ sinh',0,'Bệnh nhân đã rời giường, đang dọn dẹp, vệ sinh');
/*!40000 ALTER TABLE `trang_thai_giuong` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `dang_ky_ca_truc`
--

DROP TABLE IF EXISTS `dang_ky_ca_truc`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dang_ky_ca_truc` (
  `MaDangKy` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `MaNhanVien` int(11) NOT NULL,
  `NgayTruc` date NOT NULL,
  `CaTruc` enum('SANG','CHIEU','DEM') COLLATE utf8mb4_unicode_ci NOT NULL,
  `CreatedAt` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`MaDangKy`),
  UNIQUE KEY `uq_catruc_nguoi_ngay_ca` (`MaNhanVien`,`NgayTruc`,`CaTruc`),
  KEY `idx_catruc_ngay` (`NgayTruc`),
  CONSTRAINT `fk_dang_ky_ca_truc_nhan_vien` FOREIGN KEY (`MaNhanVien`) REFERENCES `nhan_vien` (`MaNhanVien`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=68 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dang_ky_ca_truc`
--

LOCK TABLES `dang_ky_ca_truc` WRITE;
/*!40000 ALTER TABLE `dang_ky_ca_truc` DISABLE KEYS */;
INSERT INTO `dang_ky_ca_truc` VALUES (21,28,'2026-10-15','SANG','2026-10-15 22:58:18'),(22,28,'2026-10-15','CHIEU','2026-10-15 22:58:18'),(23,26,'2026-10-15','SANG','2026-10-15 22:58:18'),(24,26,'2026-10-15','CHIEU','2026-10-15 22:58:18'),(25,26,'2026-10-16','SANG','2026-10-15 22:58:29'),(26,19,'2026-10-16','SANG','2026-10-15 22:59:23'),(27,28,'2026-10-16','CHIEU','2026-10-16 07:30:17'),(28,26,'2026-11-16','SANG','2026-11-16 10:02:54'),(29,28,'2026-11-17','SANG','2026-11-16 10:09:07'),(31,27,'2026-11-23','SANG','2026-11-23 09:22:47'),(32,20,'2026-11-24','SANG','2026-11-23 09:30:40'),(34,19,'2026-12-17','CHIEU','2026-12-17 20:34:01'),(36,26,'2026-12-19','SANG','2026-12-17 20:34:40'),(38,20,'2026-12-21','SANG','2026-12-18 07:26:58'),(39,20,'2026-12-21','CHIEU','2026-12-18 07:27:02'),(40,20,'2026-12-22','CHIEU','2026-12-18 07:27:04'),(41,20,'2026-12-23','SANG','2026-12-18 07:27:07'),(42,20,'2026-12-24','SANG','2026-12-18 07:27:09'),(43,20,'2026-12-25','SANG','2026-12-18 07:29:07'),(44,20,'2026-12-23','CHIEU','2026-12-18 07:29:11'),(45,19,'2026-12-24','SANG','2026-12-24 18:16:35'),(46,19,'2026-12-24','CHIEU','2026-12-24 18:16:35'),(47,26,'2026-12-21','SANG','2026-12-24 18:24:43'),(48,26,'2026-12-21','CHIEU','2026-12-24 18:24:49'),(49,19,'2026-12-21','SANG','2026-12-24 18:24:54'),(50,19,'2026-12-21','CHIEU','2026-12-24 18:24:58'),(53,26,'2026-12-22','CHIEU','2026-12-24 18:26:31'),(54,19,'2026-12-22','CHIEU','2026-12-24 18:26:31'),(59,26,'2026-12-25','SANG','2026-12-24 18:26:50'),(60,28,'2026-12-25','SANG','2026-12-24 18:26:50'),(61,19,'2026-12-25','SANG','2026-12-24 18:26:50'),(62,26,'2026-12-25','CHIEU','2026-12-24 18:27:00'),(63,28,'2026-12-25','CHIEU','2026-12-24 18:27:00'),(64,19,'2026-12-25','CHIEU','2026-12-24 18:27:00'),(65,19,'2026-12-26','SANG','2026-12-24 20:01:29'),(66,19,'2026-12-26','CHIEU','2026-12-24 20:01:42'),(67,19,'2026-12-27','SANG','2026-12-24 20:18:38');
/*!40000 ALTER TABLE `dang_ky_ca_truc` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tang`
--

DROP TABLE IF EXISTS `tang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tang` (
  `MaTang` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `TenTang` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `MoTa` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `TrangThai` enum('HOAT_DONG','NGUNG_HOAT_DONG') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'HOAT_DONG',
  PRIMARY KEY (`MaTang`),
  UNIQUE KEY `uq_tang_ten` (`TenTang`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tang`
--

LOCK TABLES `tang` WRITE;
/*!40000 ALTER TABLE `tang` DISABLE KEYS */;
INSERT INTO `tang` VALUES (1,'Tầng trệt','Hồi sức cấp cứu, Khám bệnh, Cận lâm sàng','HOAT_DONG'),(2,'Tầng 1','Khoa Sản, Khoa Nhi','HOAT_DONG'),(3,'Tầng 2','Khoa Ngoại, Khoa Nội Tổng hợp','HOAT_DONG'),(4,'Tầng 3','Khoa Phẫu thuật - Gây mê hồi sức','HOAT_DONG');
/*!40000 ALTER TABLE `tang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `khoa`
--

DROP TABLE IF EXISTS `khoa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `khoa` (
  `MaKhoa` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `TenKhoa` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaTang` int(10) unsigned NOT NULL,
  `MoTa` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `TrangThai` enum('HOAT_DONG','NGUNG_HOAT_DONG') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'HOAT_DONG',
  PRIMARY KEY (`MaKhoa`),
  UNIQUE KEY `uq_khoa_ten` (`TenKhoa`),
  UNIQUE KEY `uq_khoa_ma_tang` (`MaKhoa`,`MaTang`),
  KEY `idx_khoa_tang` (`MaTang`),
  KEY `idx_khoa_trangthai` (`TrangThai`),
  CONSTRAINT `fk_khoa_tang` FOREIGN KEY (`MaTang`) REFERENCES `tang` (`MaTang`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `khoa`
--

LOCK TABLES `khoa` WRITE;
/*!40000 ALTER TABLE `khoa` DISABLE KEYS */;
INSERT INTO `khoa` VALUES (1,'Khoa Hồi sức cấp cứu',1,NULL,'HOAT_DONG'),(2,'Khoa Khám bệnh',1,NULL,'HOAT_DONG'),(3,'Khoa Cận lâm sàng',1,NULL,'HOAT_DONG'),(4,'Khoa Sản',2,NULL,'HOAT_DONG'),(5,'Khoa Nhi',2,NULL,'HOAT_DONG'),(6,'Khoa Ngoại',3,NULL,'HOAT_DONG'),(7,'Khoa Nội Tổng hợp',3,NULL,'HOAT_DONG'),(8,'Khoa Phẫu thuật - Gây mê hồi sức',4,NULL,'HOAT_DONG');
/*!40000 ALTER TABLE `khoa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `loai_phong`
--

DROP TABLE IF EXISTS `loai_phong`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `loai_phong` (
  `MaLoaiPhong` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `TenLoaiPhong` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `SoGiuong` tinyint(3) unsigned NOT NULL,
  `MoTa` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`MaLoaiPhong`),
  UNIQUE KEY `uq_loaiphong_ten` (`TenLoaiPhong`),
  UNIQUE KEY `uq_loaiphong_sogiuong` (`SoGiuong`),
  UNIQUE KEY `uq_loaiphong_ma_sogiuong` (`MaLoaiPhong`,`SoGiuong`),
  CONSTRAINT `chk_loaiphong_sogiuong` CHECK (`SoGiuong` in (1,2,4,6,8))
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `loai_phong`
--

LOCK TABLES `loai_phong` WRITE;
/*!40000 ALTER TABLE `loai_phong` DISABLE KEYS */;
INSERT INTO `loai_phong` VALUES (1,'Phòng 1 giường',1,'Phòng đơn'),(2,'Phòng 2 giường',2,NULL),(3,'Phòng 4 giường',4,NULL),(4,'Phòng 6 giường',6,NULL),(5,'Phòng 8 giường',8,NULL);
/*!40000 ALTER TABLE `loai_phong` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `phong`
--

DROP TABLE IF EXISTS `phong`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phong` (
  `MaPhong` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `SoPhong` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaKhoa` int(10) unsigned NOT NULL,
  `MaTang` int(10) unsigned NOT NULL,
  `TenPhong` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaLoaiPhong` int(10) unsigned DEFAULT NULL COMMENT 'NULL = phòng tạo từ trang Quản lý danh mục (chưa gán loại phòng)',
  `SoGiuong` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `TrangThai` enum('HOAT_DONG','BAO_TRI','NGUNG_HOAT_DONG') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'HOAT_DONG',
  `MoTa` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`MaPhong`),
  UNIQUE KEY `uq_phong_tang_sophong` (`MaTang`,`SoPhong`),
  KEY `idx_phong_sophong` (`SoPhong`),
  KEY `idx_phong_khoa` (`MaKhoa`),
  KEY `idx_phong_loai` (`MaLoaiPhong`),
  KEY `idx_phong_trangthai` (`TrangThai`),
  KEY `fk_phong_khoa_tang` (`MaKhoa`,`MaTang`),
  CONSTRAINT `fk_phong_khoa_tang` FOREIGN KEY (`MaKhoa`, `MaTang`) REFERENCES `khoa` (`MaKhoa`, `MaTang`),
  CONSTRAINT `fk_phong_loai` FOREIGN KEY (`MaLoaiPhong`) REFERENCES `loai_phong` (`MaLoaiPhong`),
  CONSTRAINT `chk_phong_sogiuong` CHECK (`SoGiuong` between 0 and 99)
) ENGINE=InnoDB AUTO_INCREMENT=63 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phong`
--

LOCK TABLES `phong` WRITE;
/*!40000 ALTER TABLE `phong` DISABLE KEYS */;
INSERT INTO `phong` VALUES (1,'PK01',2,1,'Phòng khám 01',1,2,'HOAT_DONG','Số phòng đặt giả định'),(2,'PK02',2,1,'Phòng khám 02',1,1,'HOAT_DONG','Số phòng đặt giả định'),(3,'PK03',2,1,'Phòng khám 03',1,1,'HOAT_DONG','Số phòng đặt giả định'),(4,'PK04',2,1,'Phòng khám 04',1,1,'HOAT_DONG','Số phòng đặt giả định'),(5,'PK05',2,1,'Phòng khám 05',1,1,'HOAT_DONG','Số phòng đặt giả định'),(6,'PK06',2,1,'Phòng khám 06',1,1,'HOAT_DONG','Số phòng đặt giả định'),(7,'PK07',2,1,'Phòng khám 07',1,1,'HOAT_DONG','Số phòng đặt giả định'),(8,'PK08',2,1,'Phòng khám 08',1,1,'HOAT_DONG','Số phòng đặt giả định'),(9,'PK09',2,1,'Phòng khám 09',1,1,'HOAT_DONG','Số phòng đặt giả định'),(10,'PK10',2,1,'Phòng khám 10',1,1,'HOAT_DONG','Số phòng đặt giả định'),(11,'PK11',2,1,'Phòng khám 11',1,1,'HOAT_DONG','Số phòng đặt giả định'),(12,'PK12',2,1,'Phòng khám 12',1,1,'HOAT_DONG','Số phòng đặt giả định'),(13,'PK13',2,1,'Phòng khám 13',1,1,'HOAT_DONG','Số phòng đặt giả định'),(14,'PK14',2,1,'Phòng khám 14',1,1,'HOAT_DONG','Số phòng đặt giả định'),(15,'PK15',2,1,'Phòng khám 15',1,1,'HOAT_DONG','Số phòng đặt giả định'),(16,'PK16',2,1,'Phòng khám 16',1,1,'HOAT_DONG','Số phòng đặt giả định'),(22,'CC01',1,1,'Phòng cấp cứu',3,4,'HOAT_DONG','Số phòng đặt giả định'),(23,'101',4,2,'Phòng 101',3,4,'HOAT_DONG','Dữ liệu mẫu'),(24,'102',4,2,'Phòng 102',2,2,'HOAT_DONG','Dữ liệu mẫu'),(25,'103',4,2,'Phòng 103',3,4,'HOAT_DONG','Dữ liệu mẫu'),(26,'104',4,2,'Phòng 104',2,2,'HOAT_DONG','Dữ liệu mẫu'),(27,'105',4,2,'Phòng 105',1,1,'HOAT_DONG','Dữ liệu mẫu'),(28,'106',4,2,'Phòng 106',1,1,'HOAT_DONG','Dữ liệu mẫu'),(29,'107',4,2,'Phòng 107',3,4,'HOAT_DONG','Dữ liệu mẫu'),(30,'108',4,2,'Phòng 108',2,2,'HOAT_DONG','Dữ liệu mẫu'),(31,'109',4,2,'Phòng 109',2,2,'HOAT_DONG','Dữ liệu mẫu'),(32,'110',5,2,'Phòng 110',4,6,'HOAT_DONG','Dữ liệu mẫu'),(33,'111',5,2,'Phòng 111',3,4,'HOAT_DONG','Dữ liệu mẫu'),(34,'112',5,2,'Phòng 112',3,4,'HOAT_DONG','Dữ liệu mẫu'),(35,'113',5,2,'Phòng 113',2,2,'HOAT_DONG','Dữ liệu mẫu'),(36,'114',5,2,'Phòng 114',2,2,'HOAT_DONG','Dữ liệu mẫu'),(37,'115',5,2,'Phòng 115',3,4,'HOAT_DONG','Dữ liệu mẫu'),(38,'116',5,2,'Phòng 116',2,2,'HOAT_DONG','Dữ liệu mẫu'),(39,'117',5,2,'Phòng 117',1,1,'HOAT_DONG','Dữ liệu mẫu'),(40,'118',5,2,'Phòng 118',1,1,'BAO_TRI','Dữ liệu mẫu: phòng đang bảo trì'),(41,'201',7,3,'Phòng 201',3,4,'HOAT_DONG','Dữ liệu mẫu'),(42,'202',7,3,'Phòng 202',2,2,'HOAT_DONG','Dữ liệu mẫu'),(43,'203',7,3,'Phòng 203',2,2,'HOAT_DONG','Dữ liệu mẫu'),(44,'204',7,3,'Phòng 204',2,2,'HOAT_DONG','Dữ liệu mẫu'),(45,'205',7,3,'Phòng 205',2,2,'HOAT_DONG','Dữ liệu mẫu'),(46,'206',7,3,'Phòng 206',2,2,'HOAT_DONG','Dữ liệu mẫu'),(47,'207',7,3,'Phòng 207',1,1,'HOAT_DONG','Dữ liệu mẫu'),(48,'208',7,3,'Phòng 208',1,1,'HOAT_DONG','Dữ liệu mẫu'),(49,'209',7,3,'Phòng 209',1,1,'HOAT_DONG','Dữ liệu mẫu'),(50,'210',7,3,'Phòng 210',1,1,'HOAT_DONG','Dữ liệu mẫu'),(51,'211',6,3,'Phòng 211',3,4,'HOAT_DONG','Dữ liệu mẫu'),(52,'212',6,3,'Phòng 212',2,2,'HOAT_DONG','Dữ liệu mẫu'),(53,'213',6,3,'Phòng 213',2,2,'HOAT_DONG','Dữ liệu mẫu'),(54,'214',6,3,'Phòng 214',2,2,'HOAT_DONG','Dữ liệu mẫu'),(55,'215',6,3,'Phòng 215',2,2,'HOAT_DONG','Dữ liệu mẫu'),(56,'216',6,3,'Phòng 216',1,1,'HOAT_DONG','Dữ liệu mẫu'),(57,'217',6,3,'Phòng 217',1,1,'HOAT_DONG','Dữ liệu mẫu'),(58,'218',6,3,'Phòng 218',1,1,'HOAT_DONG','Dữ liệu mẫu'),(59,'219',6,3,'Phòng 219',2,2,'HOAT_DONG','Dữ liệu mẫu'),(60,'220',6,3,'Phòng 220',1,1,'HOAT_DONG','Dữ liệu mẫu'),(61,'GCLS1',3,1,'Phòng CLS1',NULL,1,'HOAT_DONG',NULL);
/*!40000 ALTER TABLE `phong` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_PHONG_BU BEFORE UPDATE ON PHONG
FOR EACH ROW
BEGIN
  IF NEW.SoGiuong <> OLD.SoGiuong
     AND NEW.SoGiuong < (SELECT COUNT(*) FROM GIUONG WHERE MaPhong = NEW.MaPhong) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Số giường mới nhỏ hơn số giường đã tạo trong phòng';
  END IF;
  IF (NEW.MaKhoa <> OLD.MaKhoa OR NEW.MaTang <> OLD.MaTang)
     AND EXISTS (SELECT 1 FROM GIUONG WHERE MaPhong = NEW.MaPhong AND TrangThai = 'DANG_DIEU_TRI') THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Phòng đang có bệnh nhân, không thể đổi khoa hoặc tầng';
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `tai_khoan`
--

DROP TABLE IF EXISTS `tai_khoan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tai_khoan` (
  `MaTaiKhoan` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `MaNhanVien` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `TenDangNhap` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `MatKhau` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Lưu chuỗi băm từ password_hash() của PHP, không lưu mật khẩu thô',
  `HoTen` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `VaiTro` enum('ADMIN','GIAM_DOC','BAC_SI','DIEU_DUONG') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'DIEU_DUONG',
  `MaKhoa` int(10) unsigned DEFAULT NULL COMMENT 'Khoa công tác; NULL = toàn viện (Admin, Giám đốc)',
  `TrangThai` enum('HOAT_DONG','KHOA') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'HOAT_DONG',
  `LanDangNhapCuoi` datetime DEFAULT NULL,
  `CreatedAt` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`MaTaiKhoan`),
  UNIQUE KEY `uq_taikhoan_tendangnhap` (`TenDangNhap`),
  UNIQUE KEY `uq_taikhoan_manhanvien` (`MaNhanVien`),
  KEY `idx_taikhoan_vaitro` (`VaiTro`),
  KEY `idx_taikhoan_khoa` (`MaKhoa`),
  CONSTRAINT `fk_taikhoan_khoa` FOREIGN KEY (`MaKhoa`) REFERENCES `khoa` (`MaKhoa`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tai_khoan`
--

LOCK TABLES `tai_khoan` WRITE;
/*!40000 ALTER TABLE `tai_khoan` DISABLE KEYS */;
INSERT INTO `tai_khoan` VALUES (1,'NV-001','admin','$2y$10$0oATBXDuyUFaXb897kIwE.URFOpkMBXqGZKxpnG3FOvSaRrD/VW0i','Quản trị hệ thống','ADMIN',1,'HOAT_DONG','2026-12-25 09:46:44','2026-10-11 22:38:07'),(22,'19','dieuduong4','$2y$10$mQh341s1LjCMxMz9Qdjq2usHwTCWo2k3b0pYBJEmwR/BURwt.8wf.','điều dưỡng 4','DIEU_DUONG',4,'HOAT_DONG','2026-12-24 19:56:47','2026-10-15 22:51:32'),(23,'20','dieuduong5','$2y$10$dSIzgBgNmjilZoiOv.vGMexaGaEjw80GmcSc6aJlzwWNKz.KX5txO','điều dưỡng 5','DIEU_DUONG',5,'HOAT_DONG','2026-12-24 18:35:41','2026-10-15 22:51:52'),(28,'25','bacsi3','$2y$10$g6qP5VHGveGALtboU2na9O2bkKYTyo9fDa0i4w3xM45ItTzSoADU.','Bác sĩ 3','BAC_SI',3,'HOAT_DONG',NULL,'2026-10-15 22:54:11'),(29,'26','bacsi4','$2y$10$1XUFlOY3cYAQdmwvWlwy9OA0j1Lq0VFbUWKrXjm8iIDXQQuAtTGJq','bác sĩ 4','BAC_SI',4,'HOAT_DONG','2026-12-24 21:25:58','2026-10-15 22:54:28'),(30,'27','bacsi5','$2y$10$qSt22IuT1ldHG5AV5QhENurLc6w5TSP4kvgzLmVd.RaoNcCzmYKlO','bác sĩ 5','BAC_SI',5,'HOAT_DONG','2026-12-11 07:32:27','2026-10-15 22:54:46'),(31,'29','dieuduong1','$2y$10$jINRttIBNGW0eRNPeRuRy.ghiVbsUgbIM6DcBPE4ttYfxvPMoG.Zu','điều dưỡng 1','DIEU_DUONG',1,'HOAT_DONG',NULL,'2026-10-15 23:18:43'),(32,'30','bacsi1','$2y$10$wUkH.G/NKBo0nTvdzwQOi.nn867Ovxt4yY4B2uIP45uEu9SmUKn4a','bác sĩ 1','BAC_SI',1,'HOAT_DONG','2026-11-13 07:17:27','2026-10-15 23:19:08'),(34,'32','nhu','$2y$10$ndHx2OjXXNq4jZGCOnErA.Wd4KlyZ1wQWRFoYfC0KEYUn8P8DIUAG','Như','DIEU_DUONG',5,'HOAT_DONG',NULL,'2026-10-16 14:54:35'),(36,'34','giamdoc','$2y$10$soCWtCHHnwNdzpDoQVNPg.lVc7BbedtgBrthFHiGkyWvTFUgAms8q','Giamdoc','GIAM_DOC',1,'HOAT_DONG','2026-12-25 09:28:55','2026-12-24 20:45:03');
/*!40000 ALTER TABLE `tai_khoan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `phan_quyen`
--

DROP TABLE IF EXISTS `phan_quyen`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phan_quyen` (
  `MaTaiKhoan` int(10) unsigned NOT NULL,
  `ChucNang` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Xem` tinyint(1) NOT NULL DEFAULT 0,
  `Them` tinyint(1) NOT NULL DEFAULT 0,
  `Sua` tinyint(1) NOT NULL DEFAULT 0,
  `Xoa` tinyint(1) NOT NULL DEFAULT 0,
  `Xuat` tinyint(1) NOT NULL DEFAULT 0,
  `XuatBaoCao` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`MaTaiKhoan`,`ChucNang`),
  CONSTRAINT `fk_phanquyen_taikhoan` FOREIGN KEY (`MaTaiKhoan`) REFERENCES `tai_khoan` (`MaTaiKhoan`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phan_quyen`
--

LOCK TABLES `phan_quyen` WRITE;
/*!40000 ALTER TABLE `phan_quyen` DISABLE KEYS */;
INSERT INTO `phan_quyen` VALUES (1,'bao_cao',1,0,0,0,1,0),(1,'cap_nhat_trang_thai',1,1,1,0,1,0),(1,'cau_hinh',1,1,1,1,1,0),(1,'lich_truc',1,1,1,1,1,0),(1,'so_do_giuong',1,1,1,1,1,0),(1,'tiep_nhan_chuyen_giuong',1,1,1,0,1,0),(22,'Báo cáo thống kê',0,0,0,0,0,0),(22,'Cập nhật trạng thái giường',1,1,1,1,0,1),(22,'Cấu hình hệ thống',0,0,0,0,0,0),(22,'Phân công lịch trực',1,1,1,1,0,1),(22,'Quản lý danh mục',0,0,0,0,0,0),(22,'Sơ đồ giường bệnh',1,1,1,1,0,1),(22,'Tiếp nhận & chuyển giường',1,1,1,1,0,1),(23,'Báo cáo thống kê',0,0,0,0,0,0),(23,'Cập nhật trạng thái giường',1,1,1,1,0,1),(23,'Cấu hình hệ thống',0,0,0,0,0,0),(23,'Phân công lịch trực',1,1,1,1,0,1),(23,'Quản lý danh mục',0,0,0,0,0,0),(23,'Sơ đồ giường bệnh',1,1,1,1,0,1),(23,'Tiếp nhận & chuyển giường',1,1,1,1,0,1),(28,'Báo cáo thống kê',0,0,0,0,0,0),(28,'Cập nhật trạng thái giường',1,1,1,1,0,1),(28,'Cấu hình hệ thống',0,0,0,0,0,0),(28,'Phân công lịch trực',1,1,1,1,0,1),(28,'Quản lý danh mục',0,0,0,0,0,0),(28,'Sơ đồ giường bệnh',1,1,1,1,0,1),(28,'Tiếp nhận & chuyển giường',1,1,1,1,0,1),(29,'Báo cáo thống kê',0,0,0,0,0,0),(29,'Cập nhật trạng thái giường',1,1,1,1,0,1),(29,'Cấu hình hệ thống',0,0,0,0,0,0),(29,'Phân công lịch trực',1,1,1,1,0,1),(29,'Quản lý danh mục',0,0,0,0,0,0),(29,'Sơ đồ giường bệnh',1,1,1,1,0,1),(29,'Tiếp nhận & chuyển giường',1,1,1,1,0,1),(30,'Báo cáo thống kê',0,0,0,0,0,0),(30,'Cập nhật trạng thái giường',1,1,1,1,0,1),(30,'Cấu hình hệ thống',0,0,0,0,0,0),(30,'Phân công lịch trực',1,1,1,1,0,1),(30,'Quản lý danh mục',0,0,0,0,0,0),(30,'Sơ đồ giường bệnh',1,1,1,1,0,1),(30,'Tiếp nhận & chuyển giường',1,1,1,1,0,1),(31,'Báo cáo thống kê',0,0,0,0,0,0),(31,'Cập nhật trạng thái giường',1,1,1,1,0,1),(31,'Cấu hình hệ thống',0,0,0,0,0,0),(31,'Phân công lịch trực',1,1,1,1,0,1),(31,'Quản lý danh mục',0,0,0,0,0,0),(31,'Sơ đồ giường bệnh',1,1,1,1,0,1),(31,'Tiếp nhận & chuyển giường',1,1,1,1,0,1),(32,'Báo cáo thống kê',0,0,0,0,0,0),(32,'Cập nhật trạng thái giường',1,1,1,1,0,1),(32,'Cấu hình hệ thống',0,0,0,0,0,0),(32,'Phân công lịch trực',1,1,1,1,0,1),(32,'Quản lý danh mục',0,0,0,0,0,0),(32,'Sơ đồ giường bệnh',1,1,1,1,0,1),(32,'Tiếp nhận & chuyển giường',1,1,1,1,0,1),(34,'Báo cáo thống kê',0,0,0,0,0,0),(34,'Cập nhật trạng thái giường',1,1,1,1,0,1),(34,'Cấu hình hệ thống',0,0,0,0,0,0),(34,'Phân công lịch trực',1,0,0,0,0,0),(34,'Quản lý danh mục',0,0,0,0,0,0),(34,'Sơ đồ giường bệnh',1,1,1,1,0,1),(34,'Tiếp nhận & chuyển giường',1,1,1,1,0,1),(36,'Báo cáo thống kê',1,1,1,1,0,1),(36,'Cập nhật trạng thái giường',1,0,0,0,0,0),(36,'Cấu hình hệ thống',0,0,0,0,0,0),(36,'Phân công lịch trực',0,0,0,0,0,0),(36,'Quản lý danh mục',0,0,0,0,0,0),(36,'Sơ đồ giường bệnh',1,0,0,0,0,1),(36,'Tiếp nhận & chuyển giường',0,0,0,0,0,0);
/*!40000 ALTER TABLE `phan_quyen` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cau_hinh`
--

DROP TABLE IF EXISTS `cau_hinh`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cau_hinh` (
  `MaCauHinh` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `GiaTri` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `MoTa` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`MaCauHinh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cau_hinh`
--

LOCK TABLES `cau_hinh` WRITE;
/*!40000 ALTER TABLE `cau_hinh` DISABLE KEYS */;
INSERT INTO `cau_hinh` VALUES ('BED_DISPLAY_CODE_100','T2Ng2141',NULL),('BED_DISPLAY_CODE_101','T2Ng2142',NULL),('BED_DISPLAY_CODE_102','T2Ng2151',NULL),('BED_DISPLAY_CODE_103','T2Ng2152',NULL),('BED_DISPLAY_CODE_104','T2Ng2161',NULL),('BED_DISPLAY_CODE_105','T2Ng2171',NULL),('BED_DISPLAY_CODE_106','T2Ng2181',NULL),('BED_DISPLAY_CODE_107','T2Ng2191',NULL),('BED_DISPLAY_CODE_108','T2Ng2192',NULL),('BED_DISPLAY_CODE_109','T2Ng2201',NULL),('BED_DISPLAY_CODE_110','TTGCLS12',NULL),('BED_DISPLAY_CODE_26','T1S1011',NULL),('BED_DISPLAY_CODE_27','T1S1012',NULL),('BED_DISPLAY_CODE_28','T1S1013',NULL),('BED_DISPLAY_CODE_29','T1S1014',NULL),('BED_DISPLAY_CODE_30','T1S1021',NULL),('BED_DISPLAY_CODE_31','T1S1022',NULL),('BED_DISPLAY_CODE_32','T1S1031',NULL),('BED_DISPLAY_CODE_33','T1S1032',NULL),('BED_DISPLAY_CODE_34','T1S1033',NULL),('BED_DISPLAY_CODE_35','T1S1034',NULL),('BED_DISPLAY_CODE_36','T1S1041',NULL),('BED_DISPLAY_CODE_37','T1S1042',NULL),('BED_DISPLAY_CODE_38','T1S1051',NULL),('BED_DISPLAY_CODE_39','T1S1061',NULL),('BED_DISPLAY_CODE_40','T1S1071',NULL),('BED_DISPLAY_CODE_41','T1S1072',NULL),('BED_DISPLAY_CODE_42','TS11073',NULL),('BED_DISPLAY_CODE_43','T1S1074',NULL),('BED_DISPLAY_CODE_44','T1S1081',NULL),('BED_DISPLAY_CODE_45','T1S1082',NULL),('BED_DISPLAY_CODE_46','T1S1091',NULL),('BED_DISPLAY_CODE_47','T1S1092',NULL),('BED_DISPLAY_CODE_48','T1N1101',NULL),('BED_DISPLAY_CODE_49','T1N1102',NULL),('BED_DISPLAY_CODE_50','T1N1103',NULL),('BED_DISPLAY_CODE_51','T1N1104',NULL),('BED_DISPLAY_CODE_52','T1N1105',NULL),('BED_DISPLAY_CODE_53','T1N1106',NULL),('BED_DISPLAY_CODE_54','T1N1111',NULL),('BED_DISPLAY_CODE_55','T1N1112',NULL),('BED_DISPLAY_CODE_56','T1N1113',NULL),('BED_DISPLAY_CODE_57','T1N1114',NULL),('BED_DISPLAY_CODE_58','T1N1121',NULL),('BED_DISPLAY_CODE_59','T1N1122',NULL),('BED_DISPLAY_CODE_60','T1N1123',NULL),('BED_DISPLAY_CODE_61','T1N1124',NULL),('BED_DISPLAY_CODE_62','T1N1131',NULL),('BED_DISPLAY_CODE_63','T1N1132',NULL),('BED_DISPLAY_CODE_64','T1N1141',NULL),('BED_DISPLAY_CODE_65','T1N1142',NULL),('BED_DISPLAY_CODE_66','T1N1151',NULL),('BED_DISPLAY_CODE_67','T1N1152',NULL),('BED_DISPLAY_CODE_68','T1N1153',NULL),('BED_DISPLAY_CODE_69','T1N1154',NULL),('BED_DISPLAY_CODE_70','T1N1161',NULL),('BED_DISPLAY_CODE_71','T1N1162',NULL),('BED_DISPLAY_CODE_72','T1N1171',NULL),('BED_DISPLAY_CODE_73','T1N1181',NULL),('BED_DISPLAY_CODE_74','T2N2011',NULL),('BED_DISPLAY_CODE_75','T2N2012',NULL),('BED_DISPLAY_CODE_76','T2N2013',NULL),('BED_DISPLAY_CODE_77','T2N2014',NULL),('BED_DISPLAY_CODE_78','T2N2021',NULL),('BED_DISPLAY_CODE_79','T2N2022',NULL),('BED_DISPLAY_CODE_80','T2N2031',NULL),('BED_DISPLAY_CODE_81','T2N2032',NULL),('BED_DISPLAY_CODE_82','T2N2041',NULL),('BED_DISPLAY_CODE_83','T2N2042',NULL),('BED_DISPLAY_CODE_84','T2N2051',NULL),('BED_DISPLAY_CODE_85','T2N2052',NULL),('BED_DISPLAY_CODE_86','T2N2061',NULL),('BED_DISPLAY_CODE_87','T2N2062',NULL),('BED_DISPLAY_CODE_88','T2N2071',NULL),('BED_DISPLAY_CODE_89','T2N2081',NULL),('BED_DISPLAY_CODE_90','T2N2091',NULL),('BED_DISPLAY_CODE_91','T2N2101',NULL),('BED_DISPLAY_CODE_92','T2Ng2111',NULL),('BED_DISPLAY_CODE_93','T2Ng2112',NULL),('BED_DISPLAY_CODE_94','T2Ng2113',NULL),('BED_DISPLAY_CODE_95','T2Ng2114',NULL),('BED_DISPLAY_CODE_96','T2Ng2121',NULL),('BED_DISPLAY_CODE_97','T2Ng2122',NULL),('BED_DISPLAY_CODE_98','T2Ng2131',NULL),('BED_DISPLAY_CODE_99','T2Ng2132',NULL),('canh_bao_qua_tai','0','Cảnh báo quá tải giường (1/0), dùng cho Module 3'),('dia_chi','TP. Cao Lãnh, Đồng Tháp','Địa chỉ'),('dinh_dang_ngay','DD/MM/YYYY','Định dạng ngày tháng'),('ghi_nhat_ky','1','Ghi nhật ký truy cập (1/0)'),('lich_sao_luu','NGAY','Lịch sao lưu: NGAY, 12GIO, TUAN, KHONG'),('ma_benh_vien','','Mã bệnh viện (BYT)'),('mui_gio','Asia/Ho_Chi_Minh','Múi giờ'),('phien_ban','2.4.1','Phiên bản hệ thống'),('so_ban_giu','30','Số bản sao lưu giữ lại'),('ten_benh_vien','Bệnh viện Đa khoa Tâm Trí Cao Lãnh','Tên bệnh viện'),('tu_dong_sao_luu','1','Bật sao lưu tự động (1/0)');
/*!40000 ALTER TABLE `cau_hinh` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-25  9:54:07
