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
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `benh_nhan`
--

LOCK TABLES `benh_nhan` WRITE;
/*!40000 ALTER TABLE `benh_nhan` DISABLE KEYS */;
INSERT INTO `benh_nhan` VALUES (1,'HS000001','Nguyễn Văn An','1985-03-12','NAM','087085000001','0900000001',NULL,'TP. Cao Lãnh, Đồng Tháp','Nghề nông','Nguyễn Thị Hoa','0910000001','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(2,'HS000002','Trần Thị Bích','1990-07-25','NU','087090000002','0900000002',NULL,'TP. Cao Lãnh, Đồng Tháp','Giáo viên','Trần Văn Bình','0910000002','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(3,'HS000003','Lê Hoàng Cường','1978-11-02','NAM','087078000003','0900000003',NULL,'TP. Cao Lãnh, Đồng Tháp','Tài xế','Lê Thị Cúc','0910000003','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(4,'HS000004','Phạm Thị Dung','1995-05-18','NU','087095000004','0900000004',NULL,'TP. Cao Lãnh, Đồng Tháp','Nhân viên văn phòng','Phạm Văn Dũng','0910000004','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(5,'HS000005','Võ Minh Em','2019-09-09','NAM',NULL,NULL,NULL,'TP. Cao Lãnh, Đồng Tháp','Học sinh mầm non','Võ Văn Em','0910000005','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(6,'HS000006','Đặng Thị Phương','1992-01-30','NU','087092000006','0900000006',NULL,'TP. Cao Lãnh, Đồng Tháp','Buôn bán nhỏ','Đặng Văn Phát','0910000006','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(7,'HS000007','Huỳnh Văn Giang','1960-12-05','NAM','087060000007','0900000007',NULL,'TP. Cao Lãnh, Đồng Tháp','Đã nghỉ hưu','Huỳnh Thị Giao','0910000007','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(8,'HS000008','Bùi Quốc Hùng','1983-04-22','NAM','087083000008','0900000008',NULL,'TP. Cao Lãnh, Đồng Tháp','Công nhân','Bùi Thị Hằng','0910000008','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(9,'HS000009','Ngô Gia Hân','2021-02-14','NU',NULL,NULL,NULL,'TP. Cao Lãnh, Đồng Tháp','Chưa đi học','Ngô Văn Hải','0910000009','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(10,'HS000010','Lý Thị Kim','1998-08-08','NU','087098000010','0900000010',NULL,'TP. Cao Lãnh, Đồng Tháp','Sinh viên','Lý Văn Khoa','0910000010','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(11,'HS000011','Trương Bảo Long','2017-06-01','NAM',NULL,NULL,NULL,'TP. Cao Lãnh, Đồng Tháp','Học sinh tiểu học','Trương Thị Lan','0910000011','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(12,'HS000012','Mai Thị Mỹ','1970-10-10','NU','087070000012','0900000012',NULL,'TP. Cao Lãnh, Đồng Tháp','Nội trợ','Mai Văn Minh','0910000012','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(13,'HS000013','Phan Văn Nam','1988-03-03','NAM','087088000013','0900000013',NULL,'TP. Cao Lãnh, Đồng Tháp','Kỹ thuật viên','Phan Thị Nga','0910000013','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(14,'HS000014','Đỗ Thị Oanh','1999-09-19','NU','087099000014','0900000014',NULL,'TP. Cao Lãnh, Đồng Tháp','Nhân viên bán hàng','Đỗ Văn Ổn','0910000014','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(15,'HS000015','Châu Văn Phúc','1955-07-07','NAM','087055000015','0900000015',NULL,'TP. Cao Lãnh, Đồng Tháp','Đã nghỉ hưu','Châu Thị Phụng','0910000015','TP. Cao Lãnh, Đồng Tháp','Dữ liệu mẫu','2026-10-11 22:38:07'),(16,'HS000016','Thái Thị Cẩm Như','2005-07-18','NU','0873005089','0376379374','0963719g666883','Cần Thơ',NULL,NULL,NULL,NULL,NULL,'2026-10-12 05:42:01'),(17,'HS000017','Cao Minh Huy','2003-06-12','NAM','12345678900','1233470987','12234455','Đồng Tháp',NULL,NULL,NULL,NULL,NULL,'2026-10-12 07:45:24'),(18,'HS000018','Lê Thị Thu','2009-03-26','NU','098765345678','0987245689',NULL,'Cao  Lãnh',NULL,NULL,NULL,NULL,NULL,'2026-10-12 10:48:04'),(19,'HS000019','Lâm Trấn An','2020-04-03','NAM','234564378908','0982345678',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-12 10:49:14'),(20,'HS000020','Huỳnh Hào','1999-12-02','NAM','678904324567',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-12 10:50:25'),(21,'HS000021','Nguyễn Thị Thùy Dung','1994-11-23','NU','778906533234',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-12 10:51:48'),(22,'HS000022','Trần Minh Khôi','2022-01-20','NAM','123456789009',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-12 10:52:56'),(23,'HS000023','NHƯ','2020-06-11','NU',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-12 13:11:23'),(24,'HS000024','Lê Thị Cẩm Giang','2017-12-20','NU',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-13 20:29:03'),(25,'HS000025','Trần Minh Tú','1998-05-06','NAM',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-13 21:33:38');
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
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tiep_nhan_noi_tru`
--

LOCK TABLES `tiep_nhan_noi_tru` WRITE;
/*!40000 ALTER TABLE `tiep_nhan_noi_tru` DISABLE KEYS */;
INSERT INTO `tiep_nhan_noi_tru` VALUES (1,1,7,'2026-10-08 22:38:06','2026-10-12 08:13:00','Sốt cao, ho kéo dài','Viêm phổi','BS. Nguyễn Văn Hòa','BINH_THUONG','DA_XUAT_VIEN','Dữ liệu mẫu\n[Xuất viện] Chẩn đoán cuối: Viêm phổi | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.','2026-10-11 22:38:07','2026-10-12 13:14:11',NULL,'normal'),(2,2,7,'2026-10-09 22:38:06','2026-10-13 16:45:00','Đau thượng vị','Viêm dạ dày','BS. Nguyễn Văn Hòa','BINH_THUONG','DA_XUAT_VIEN','Dữ liệu mẫu\n[Xuất viện] Chẩn đoán cuối: Viêm dạ dày | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.','2026-10-11 22:38:07','2026-10-13 21:45:52',NULL,'against'),(3,3,7,'2026-10-10 22:38:06',NULL,'Đau bụng hố chậu phải','Nghi viêm ruột thừa','BS. Trần Minh Khôi','BINH_THUONG','DANG_DIEU_TRI','Dữ liệu mẫu\nChuyển giường từ G96 → G74. Lý do: Cần chuyên khoa khác can thiệp','2026-10-11 22:38:07','2026-10-12 07:41:19',96,NULL),(4,4,4,'2026-10-09 22:38:06',NULL,'Chuyển dạ','Thai 39 tuần','BS. Lê Thị Hạnh','BINH_THUONG','DANG_DIEU_TRI','Dữ liệu mẫu','2026-10-11 22:38:07','2026-10-11 22:38:07',32,NULL),(5,5,1,'2026-10-09 22:38:06','2026-10-12 02:54:00','Sốt, ho','Viêm phế quản','BS. Phạm Thanh Tâm','BINH_THUONG','DA_XUAT_VIEN','Dữ liệu mẫu\nChuyển giường từ G54 → G23. Lý do: Cần chuyên khoa khác can thiệp','2026-10-11 22:38:07','2026-10-12 07:55:04',54,NULL),(6,6,4,'2026-10-11 20:38:00',NULL,'Đau bụng thai kỳ','Theo dõi thai 34 tuần','BS. Lê Thị Hạnh','BINH_THUONG','DANG_DIEU_TRI','Dữ liệu mẫu','2026-10-11 22:38:07','2026-10-12 05:46:33',27,NULL),(7,7,7,'2026-10-01 22:38:06','2026-10-07 22:38:06','Tăng huyết áp','Tăng huyết áp độ 2','BS. Nguyễn Văn Hòa','BINH_THUONG','DA_XUAT_VIEN','Dữ liệu mẫu','2026-10-11 22:38:07','2026-10-11 22:38:07',78,NULL),(8,8,6,'2026-10-01 22:38:06','2026-10-05 22:38:06','Chấn thương cẳng tay','Gãy hai xương cẳng tay','BS. Trần Minh Khôi','BINH_THUONG','DA_XUAT_VIEN','Dữ liệu mẫu','2026-10-11 22:38:07','2026-10-11 22:38:07',92,NULL),(9,1,7,'2026-08-12 22:38:06','2026-08-17 22:38:06','Đau lưng','Thoái hóa cột sống','BS. Nguyễn Văn Hòa','BINH_THUONG','DA_XUAT_VIEN','Dữ liệu mẫu','2026-10-11 22:38:07','2026-10-11 22:38:07',74,NULL),(10,9,5,'2026-10-06 22:38:06',NULL,'Sốt','Sốt siêu vi','BS. Phạm Thanh Tâm','BINH_THUONG','HUY','Dữ liệu mẫu','2026-10-11 22:38:07','2026-10-11 22:38:07',NULL,NULL),(11,10,4,'2026-10-05 22:38:06','2026-10-09 22:38:06','Sinh mổ theo kế hoạch','Thai 38 tuần, vết mổ cũ','BS. Lê Thị Hạnh','BINH_THUONG','DA_XUAT_VIEN','Dữ liệu mẫu','2026-10-11 22:38:07','2026-10-11 22:38:07',26,NULL),(12,11,5,'2026-10-03 22:38:06','2026-10-10 22:38:06','Khó thở, ho','Viêm tiểu phế quản','BS. Phạm Thanh Tâm','BINH_THUONG','DA_XUAT_VIEN','Dữ liệu mẫu','2026-10-11 22:38:07','2026-10-11 22:38:07',49,NULL),(13,16,4,'2026-10-12 05:42:00',NULL,'thai34 tuần tuổi','dự kiến sanh ngày 15/10','Bác sĩ 1','BINH_THUONG','DANG_DIEU_TRI',NULL,'2026-10-12 05:42:01','2026-10-12 05:42:31',26,NULL),(14,17,7,'2026-10-12 07:45:00','2026-10-12 06:20:00',NULL,'cần theo dõi','Bác sĩ 1','BINH_THUONG','DA_XUAT_VIEN','\n[Xuất viện] Chẩn đoán cuối: cần theo dõi | Kết quả: Đỡ, giảm bệnh | Lời dặn: Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.','2026-10-12 07:45:24','2026-10-12 11:21:11',NULL,'normal'),(15,18,3,'2026-10-12 10:48:00',NULL,NULL,'cần theo dõi thêm','Bác sĩ 1','BINH_THUONG','DANG_DIEU_TRI',NULL,'2026-10-12 10:48:04','2026-10-12 10:56:19',110,NULL),(16,19,1,'2026-10-12 10:52:00',NULL,NULL,'nguy kịch hô mê','Bác sĩ 1','CAP_CUU','DANG_DIEU_TRI',NULL,'2026-10-12 10:49:14','2026-10-12 10:53:25',24,NULL),(17,20,2,'2026-10-12 10:48:00',NULL,NULL,'thở khò khè không thở sâu',NULL,'BINH_THUONG','DANG_DIEU_TRI',NULL,'2026-10-12 10:50:25','2026-10-12 10:54:10',1,NULL),(18,21,6,'2026-10-12 10:48:00',NULL,NULL,'viêm ruột thừa',NULL,'BINH_THUONG','DANG_DIEU_TRI',NULL,'2026-10-12 10:51:48','2026-10-12 10:54:23',92,NULL),(19,22,5,'2026-10-12 10:48:00',NULL,NULL,'Sốt cao đỗ mồ hôi lạnh',NULL,'BINH_THUONG','DANG_DIEU_TRI',NULL,'2026-10-12 10:52:56','2026-10-12 10:54:17',48,NULL),(20,23,6,'2026-10-12 13:11:00',NULL,NULL,'SỐT CAO','Bác sĩ 1','BINH_THUONG','DANG_DIEU_TRI','\nChuyển giường từ G50 → G51. Lý do: Sắp xếp lại theo mức độ bệnh lý\nChuyển giường từ G51 → G93. Lý do: Sắp xếp lại theo mức độ bệnh lý','2026-10-12 13:11:23','2026-10-12 13:21:21',50,NULL),(21,24,7,'2026-10-13 20:29:00',NULL,NULL,'cần quan sát thêm','Bác sĩ 1','BINH_THUONG','DANG_DIEU_TRI',NULL,'2026-10-13 20:29:03','2026-10-13 20:29:28',82,NULL),(22,25,7,'2026-10-13 21:33:38',NULL,NULL,'Cần theo dõi thêm','Bác sĩ 1','BINH_THUONG','CHO_PHAN_GIUONG',NULL,'2026-10-13 21:33:38','2026-10-13 21:33:38',NULL,NULL);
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
) ENGINE=InnoDB AUTO_INCREMENT=111 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `giuong`
--

LOCK TABLES `giuong` WRITE;
/*!40000 ALTER TABLE `giuong` DISABLE KEYS */;
INSERT INTO `giuong` VALUES (1,1,1,'DANG_DIEU_TRI','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(2,2,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(3,3,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(4,4,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(5,5,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(6,6,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(7,7,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(8,8,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(9,9,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(10,10,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(11,11,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(12,12,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(13,13,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(14,14,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(15,15,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(16,16,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(17,17,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(18,18,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(19,19,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(20,20,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(21,21,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(22,22,1,'VỆ SINH','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(23,22,2,'DANG_DIEU_TRI','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(24,22,3,'DANG_DIEU_TRI','Vị trí số 3 trong phòng','Dữ liệu mẫu'),(25,22,4,'TRONG','Vị trí số 4 trong phòng','Dữ liệu mẫu'),(26,23,1,'DANG_DIEU_TRI','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(27,23,2,'DANG_DIEU_TRI','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(28,23,3,'TRONG','Vị trí số 3 trong phòng','Dữ liệu mẫu'),(29,23,4,'TRONG','Vị trí số 4 trong phòng','Dữ liệu mẫu'),(30,24,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(31,24,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(32,25,1,'DANG_DIEU_TRI','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(33,25,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(34,25,3,'TRONG','Vị trí số 3 trong phòng','Dữ liệu mẫu'),(35,25,4,'TRONG','Vị trí số 4 trong phòng','Dữ liệu mẫu'),(36,26,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(37,26,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(38,27,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(39,28,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(40,29,1,'BAO_TRI','Vị trí số 1 trong phòng','Dữ liệu mẫu: giường đang bảo trì'),(41,29,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(42,29,3,'TRONG','Vị trí số 3 trong phòng','Dữ liệu mẫu'),(43,29,4,'TRONG','Vị trí số 4 trong phòng','Dữ liệu mẫu'),(44,30,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(45,30,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(46,31,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(47,31,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(48,32,1,'DANG_DIEU_TRI','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(49,32,2,'VỆ SINH','Vị trí số 2 trong phòng','Dữ liệu mẫu: giường đang vệ sinh'),(50,32,3,'VỆ SINH','Vị trí số 3 trong phòng','Dữ liệu mẫu'),(51,32,4,'VỆ SINH','Vị trí số 4 trong phòng','Dữ liệu mẫu'),(52,32,5,'TRONG','Vị trí số 5 trong phòng','Dữ liệu mẫu'),(53,32,6,'TRONG','Vị trí số 6 trong phòng','Dữ liệu mẫu'),(54,33,1,'VỆ SINH','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(55,33,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(56,33,3,'TRONG','Vị trí số 3 trong phòng','Dữ liệu mẫu'),(57,33,4,'TRONG','Vị trí số 4 trong phòng','Dữ liệu mẫu'),(58,34,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(59,34,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(60,34,3,'TRONG','Vị trí số 3 trong phòng','Dữ liệu mẫu'),(61,34,4,'TRONG','Vị trí số 4 trong phòng','Dữ liệu mẫu'),(62,35,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(63,35,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(64,36,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(65,36,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(66,37,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(67,37,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(68,37,3,'TRONG','Vị trí số 3 trong phòng','Dữ liệu mẫu'),(69,37,4,'TRONG','Vị trí số 4 trong phòng','Dữ liệu mẫu'),(70,38,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(71,38,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(72,39,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(73,40,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(74,41,1,'DANG_DIEU_TRI','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(75,41,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(76,41,3,'TRONG','Vị trí số 3 trong phòng','Dữ liệu mẫu'),(77,41,4,'TRONG','Vị trí số 4 trong phòng','Dữ liệu mẫu'),(78,42,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(79,42,2,'VỆ SINH','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(80,43,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(81,43,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(82,44,1,'DANG_DIEU_TRI','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(83,44,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(84,45,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(85,45,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(86,46,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(87,46,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(88,47,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(89,48,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(90,49,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(91,50,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(92,51,1,'DANG_DIEU_TRI','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(93,51,2,'DANG_DIEU_TRI','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(94,51,3,'TRONG','Vị trí số 3 trong phòng','Dữ liệu mẫu'),(95,51,4,'TRONG','Vị trí số 4 trong phòng','Dữ liệu mẫu'),(96,52,1,'VỆ SINH','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(97,52,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(98,53,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(99,53,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(100,54,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(101,54,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(102,55,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(103,55,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(104,56,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(105,57,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(106,58,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(107,59,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(108,59,2,'TRONG','Vị trí số 2 trong phòng','Dữ liệu mẫu'),(109,60,1,'TRONG','Vị trí số 1 trong phòng','Dữ liệu mẫu'),(110,61,2,'DANG_DIEU_TRI',NULL,NULL);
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
  `NguoiThucHien` int(10) unsigned NOT NULL COMMENT 'Tài khoản thực hiện phân giường',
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
  KEY `fk_pg_nguoithuchien` (`NguoiThucHien`),
  KEY `fk_pg_nguoitra` (`NguoiTraGiuong`),
  CONSTRAINT `fk_pg_giuong` FOREIGN KEY (`MaGiuong`) REFERENCES `giuong` (`MaGiuong`),
  CONSTRAINT `fk_pg_nguoithuchien` FOREIGN KEY (`NguoiThucHien`) REFERENCES `tai_khoan` (`MaTaiKhoan`),
  CONSTRAINT `fk_pg_nguoitra` FOREIGN KEY (`NguoiTraGiuong`) REFERENCES `tai_khoan` (`MaTaiKhoan`),
  CONSTRAINT `fk_pg_tiepnhan` FOREIGN KEY (`MaTiepNhan`, `MaBenhNhan`) REFERENCES `tiep_nhan_noi_tru` (`MaTiepNhan`, `MaBenhNhan`),
  CONSTRAINT `chk_pg_thoigian` CHECK (`TrangThai` = 'DANG_SU_DUNG' and `ThoiGianTraGiuong` is null or `TrangThai` <> 'DANG_SU_DUNG' and `ThoiGianTraGiuong` is not null and `ThoiGianTraGiuong` >= `ThoiGianNhanGiuong`)
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phan_giuong`
--

LOCK TABLES `phan_giuong` WRITE;
/*!40000 ALTER TABLE `phan_giuong` DISABLE KEYS */;
INSERT INTO `phan_giuong` VALUES (1,1,1,78,'2026-10-08 23:08:06',NULL,'DANG_SU_DUNG',2,NULL,'Đang nằm điều trị','2026-10-11 22:38:07','2026-10-11 22:38:07',78,1),(2,2,2,79,'2026-10-09 23:08:06',NULL,'DANG_SU_DUNG',2,NULL,'Đang nằm điều trị','2026-10-11 22:38:07','2026-10-11 22:38:07',79,2),(3,3,3,96,'2026-10-10 23:08:06','2026-10-12 02:28:00','DA_TRA',2,1,'Chờ phẫu thuật','2026-10-11 22:38:07','2026-10-12 07:41:19',NULL,NULL),(4,4,4,32,'2026-10-09 23:08:06',NULL,'DANG_SU_DUNG',1,NULL,'Đang nằm điều trị','2026-10-11 22:38:07','2026-10-11 22:38:07',32,4),(5,5,5,54,'2026-10-09 23:08:06','2026-10-12 02:41:00','DA_TRA',2,1,'Đang nằm điều trị','2026-10-11 22:38:07','2026-10-12 07:41:55',NULL,NULL),(6,7,7,78,'2026-10-01 23:08:06','2026-10-07 22:38:06','DA_TRA',2,2,'Xuất viện','2026-10-11 22:38:07','2026-10-11 22:38:07',NULL,NULL),(7,8,8,92,'2026-10-01 23:08:06','2026-10-05 22:38:06','DA_TRA',2,2,'Xuất viện','2026-10-11 22:38:07','2026-10-11 22:38:07',NULL,NULL),(8,9,1,74,'2026-08-12 23:08:06','2026-08-17 22:38:06','DA_TRA',2,2,'Xuất viện','2026-10-11 22:38:07','2026-10-11 22:38:07',NULL,NULL),(9,11,10,30,'2026-10-05 22:48:06','2026-10-05 22:58:06','DA_HUY',2,2,'Phân nhầm giường, đã hủy','2026-10-11 22:38:07','2026-10-11 22:38:07',NULL,NULL),(10,11,10,26,'2026-10-05 23:08:06','2026-10-09 22:38:06','DA_TRA',2,2,'Xuất viện','2026-10-11 22:38:07','2026-10-11 22:38:07',NULL,NULL),(11,12,11,48,'2026-10-03 23:08:06','2026-10-06 22:38:06','DA_TRA',2,2,'Đổi giường theo yêu cầu','2026-10-11 22:38:07','2026-10-11 22:38:07',NULL,NULL),(12,12,11,49,'2026-10-06 22:38:06','2026-10-10 22:38:06','DA_TRA',2,2,'Xuất viện','2026-10-11 22:38:07','2026-10-11 22:38:07',NULL,NULL),(13,13,16,26,'2026-10-12 05:42:30',NULL,'DANG_SU_DUNG',1,NULL,NULL,'2026-10-12 05:42:30','2026-10-12 05:42:30',26,16),(14,6,6,27,'2026-10-12 05:46:33',NULL,'DANG_SU_DUNG',1,NULL,NULL,'2026-10-12 05:46:33','2026-10-12 05:46:33',27,6),(15,3,3,74,'2026-10-12 02:28:00',NULL,'DANG_SU_DUNG',1,NULL,'Chuyển giường từ G96 → G74. Lý do: Cần chuyên khoa khác can thiệp','2026-10-12 07:41:19','2026-10-12 07:41:19',74,3),(16,5,5,23,'2026-10-12 02:41:00',NULL,'DANG_SU_DUNG',1,NULL,'Chuyển giường từ G54 → G23. Lý do: Cần chuyên khoa khác can thiệp','2026-10-12 07:41:55','2026-10-12 07:41:55',23,5),(17,16,19,24,'2026-10-12 10:53:25',NULL,'DANG_SU_DUNG',1,NULL,NULL,'2026-10-12 10:53:25','2026-10-12 10:53:25',24,19),(18,14,17,75,'2026-10-12 10:53:34',NULL,'DANG_SU_DUNG',1,NULL,NULL,'2026-10-12 10:53:34','2026-10-12 10:53:34',75,17),(19,17,20,1,'2026-10-12 10:54:10',NULL,'DANG_SU_DUNG',1,NULL,NULL,'2026-10-12 10:54:10','2026-10-12 10:54:10',1,20),(20,19,22,48,'2026-10-12 10:54:17',NULL,'DANG_SU_DUNG',1,NULL,NULL,'2026-10-12 10:54:17','2026-10-12 10:54:17',48,22),(21,18,21,92,'2026-10-12 10:54:23',NULL,'DANG_SU_DUNG',1,NULL,NULL,'2026-10-12 10:54:23','2026-10-12 10:54:23',92,21),(22,15,18,110,'2026-10-12 10:56:19',NULL,'DANG_SU_DUNG',1,NULL,NULL,'2026-10-12 10:56:19','2026-10-12 10:56:19',110,18),(23,20,23,50,'2026-10-12 13:11:35','2026-10-12 13:11:36','DA_TRA',1,1,NULL,'2026-10-12 13:11:35','2026-10-12 13:21:07',NULL,NULL),(24,20,23,51,'2026-10-12 13:11:36','2026-10-12 13:11:37','DA_TRA',1,1,'Chuyển giường từ G50 → G51. Lý do: Sắp xếp lại theo mức độ bệnh lý','2026-10-12 13:21:07','2026-10-12 13:21:21',NULL,NULL),(25,20,23,93,'2026-10-12 13:11:37',NULL,'DANG_SU_DUNG',1,NULL,'Chuyển giường từ G51 → G93. Lý do: Sắp xếp lại theo mức độ bệnh lý','2026-10-12 13:21:21','2026-10-12 13:21:21',93,23),(26,21,24,82,'2026-10-13 20:29:28',NULL,'DANG_SU_DUNG',2,NULL,NULL,'2026-10-13 20:29:28','2026-10-13 20:29:28',82,24);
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
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dang_ky_ca_truc`
--

LOCK TABLES `dang_ky_ca_truc` WRITE;
/*!40000 ALTER TABLE `dang_ky_ca_truc` DISABLE KEYS */;
INSERT INTO `dang_ky_ca_truc` VALUES (1,4,'2026-10-12','SANG','2026-10-12 08:32:44'),(2,4,'2026-10-12','CHIEU','2026-10-12 08:32:44'),(3,5,'2026-10-12','SANG','2026-10-12 08:38:05'),(4,6,'2026-10-12','SANG','2026-10-12 08:42:34'),(5,6,'2026-10-12','CHIEU','2026-10-12 08:42:34'),(6,5,'2026-10-14','SANG','2026-10-13 21:47:10'),(7,5,'2026-10-14','CHIEU','2026-10-13 21:56:47'),(8,5,'2026-10-15','SANG','2026-10-13 21:56:59'),(9,5,'2026-10-15','CHIEU','2026-10-13 21:56:59'),(11,2,'2026-10-16','CHIEU','2026-10-13 22:28:54');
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
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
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
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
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
) ENGINE=InnoDB AUTO_INCREMENT=62 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phong`
--

LOCK TABLES `phong` WRITE;
/*!40000 ALTER TABLE `phong` DISABLE KEYS */;
INSERT INTO `phong` VALUES (1,'PK01',2,1,'Phòng khám 01',1,1,'HOAT_DONG','Số phòng đặt giả định'),(2,'PK02',2,1,'Phòng khám 02',1,1,'HOAT_DONG','Số phòng đặt giả định'),(3,'PK03',2,1,'Phòng khám 03',1,1,'HOAT_DONG','Số phòng đặt giả định'),(4,'PK04',2,1,'Phòng khám 04',1,1,'HOAT_DONG','Số phòng đặt giả định'),(5,'PK05',2,1,'Phòng khám 05',1,1,'HOAT_DONG','Số phòng đặt giả định'),(6,'PK06',2,1,'Phòng khám 06',1,1,'HOAT_DONG','Số phòng đặt giả định'),(7,'PK07',2,1,'Phòng khám 07',1,1,'HOAT_DONG','Số phòng đặt giả định'),(8,'PK08',2,1,'Phòng khám 08',1,1,'HOAT_DONG','Số phòng đặt giả định'),(9,'PK09',2,1,'Phòng khám 09',1,1,'HOAT_DONG','Số phòng đặt giả định'),(10,'PK10',2,1,'Phòng khám 10',1,1,'HOAT_DONG','Số phòng đặt giả định'),(11,'PK11',2,1,'Phòng khám 11',1,1,'HOAT_DONG','Số phòng đặt giả định'),(12,'PK12',2,1,'Phòng khám 12',1,1,'HOAT_DONG','Số phòng đặt giả định'),(13,'PK13',2,1,'Phòng khám 13',1,1,'HOAT_DONG','Số phòng đặt giả định'),(14,'PK14',2,1,'Phòng khám 14',1,1,'HOAT_DONG','Số phòng đặt giả định'),(15,'PK15',2,1,'Phòng khám 15',1,1,'HOAT_DONG','Số phòng đặt giả định'),(16,'PK16',2,1,'Phòng khám 16',1,1,'HOAT_DONG','Số phòng đặt giả định'),(17,'PK17',2,1,'Phòng khám 17',1,1,'HOAT_DONG','Số phòng đặt giả định'),(18,'PK18',2,1,'Phòng khám 18',1,1,'HOAT_DONG','Số phòng đặt giả định'),(19,'PK19',2,1,'Phòng khám 19',1,1,'HOAT_DONG','Số phòng đặt giả định'),(20,'PK20',2,1,'Phòng khám 20',1,1,'HOAT_DONG','Số phòng đặt giả định'),(21,'PK21',2,1,'Phòng khám 21',1,1,'HOAT_DONG','Số phòng đặt giả định'),(22,'CC01',1,1,'Phòng cấp cứu',3,4,'HOAT_DONG','Số phòng đặt giả định'),(23,'101',4,2,'Phòng 101',3,4,'HOAT_DONG','Dữ liệu mẫu'),(24,'102',4,2,'Phòng 102',2,2,'HOAT_DONG','Dữ liệu mẫu'),(25,'103',4,2,'Phòng 103',3,4,'HOAT_DONG','Dữ liệu mẫu'),(26,'104',4,2,'Phòng 104',2,2,'HOAT_DONG','Dữ liệu mẫu'),(27,'105',4,2,'Phòng 105',1,1,'HOAT_DONG','Dữ liệu mẫu'),(28,'106',4,2,'Phòng 106',1,1,'HOAT_DONG','Dữ liệu mẫu'),(29,'107',4,2,'Phòng 107',3,4,'HOAT_DONG','Dữ liệu mẫu'),(30,'108',4,2,'Phòng 108',2,2,'HOAT_DONG','Dữ liệu mẫu'),(31,'109',4,2,'Phòng 109',2,2,'HOAT_DONG','Dữ liệu mẫu'),(32,'110',5,2,'Phòng 110',4,6,'HOAT_DONG','Dữ liệu mẫu'),(33,'111',5,2,'Phòng 111',3,4,'HOAT_DONG','Dữ liệu mẫu'),(34,'112',5,2,'Phòng 112',3,4,'HOAT_DONG','Dữ liệu mẫu'),(35,'113',5,2,'Phòng 113',2,2,'HOAT_DONG','Dữ liệu mẫu'),(36,'114',5,2,'Phòng 114',2,2,'HOAT_DONG','Dữ liệu mẫu'),(37,'115',5,2,'Phòng 115',3,4,'HOAT_DONG','Dữ liệu mẫu'),(38,'116',5,2,'Phòng 116',2,2,'HOAT_DONG','Dữ liệu mẫu'),(39,'117',5,2,'Phòng 117',1,1,'HOAT_DONG','Dữ liệu mẫu'),(40,'118',5,2,'Phòng 118',1,1,'BAO_TRI','Dữ liệu mẫu: phòng đang bảo trì'),(41,'201',7,3,'Phòng 201',3,4,'HOAT_DONG','Dữ liệu mẫu'),(42,'202',7,3,'Phòng 202',2,2,'HOAT_DONG','Dữ liệu mẫu'),(43,'203',7,3,'Phòng 203',2,2,'HOAT_DONG','Dữ liệu mẫu'),(44,'204',7,3,'Phòng 204',2,2,'HOAT_DONG','Dữ liệu mẫu'),(45,'205',7,3,'Phòng 205',2,2,'HOAT_DONG','Dữ liệu mẫu'),(46,'206',7,3,'Phòng 206',2,2,'HOAT_DONG','Dữ liệu mẫu'),(47,'207',7,3,'Phòng 207',1,1,'HOAT_DONG','Dữ liệu mẫu'),(48,'208',7,3,'Phòng 208',1,1,'HOAT_DONG','Dữ liệu mẫu'),(49,'209',7,3,'Phòng 209',1,1,'HOAT_DONG','Dữ liệu mẫu'),(50,'210',7,3,'Phòng 210',1,1,'HOAT_DONG','Dữ liệu mẫu'),(51,'211',6,3,'Phòng 211',3,4,'HOAT_DONG','Dữ liệu mẫu'),(52,'212',6,3,'Phòng 212',2,2,'HOAT_DONG','Dữ liệu mẫu'),(53,'213',6,3,'Phòng 213',2,2,'HOAT_DONG','Dữ liệu mẫu'),(54,'214',6,3,'Phòng 214',2,2,'HOAT_DONG','Dữ liệu mẫu'),(55,'215',6,3,'Phòng 215',2,2,'HOAT_DONG','Dữ liệu mẫu'),(56,'216',6,3,'Phòng 216',1,1,'HOAT_DONG','Dữ liệu mẫu'),(57,'217',6,3,'Phòng 217',1,1,'HOAT_DONG','Dữ liệu mẫu'),(58,'218',6,3,'Phòng 218',1,1,'HOAT_DONG','Dữ liệu mẫu'),(59,'219',6,3,'Phòng 219',2,2,'HOAT_DONG','Dữ liệu mẫu'),(60,'220',6,3,'Phòng 220',1,1,'HOAT_DONG','Dữ liệu mẫu'),(61,'GCLS1',3,1,'Phòng CLS1',NULL,1,'HOAT_DONG',NULL);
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
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tai_khoan`
--

LOCK TABLES `tai_khoan` WRITE;
/*!40000 ALTER TABLE `tai_khoan` DISABLE KEYS */;
INSERT INTO `tai_khoan` VALUES (1,'NV-001','admin','$2y$10$LS9byKmPuL1opWPsAtZaUeE2RlG.D4JD9Bk50tSRyeHWs9nQ9i6w2','Quản trị hệ thống','ADMIN',NULL,'HOAT_DONG','2026-10-14 00:34:54','2026-10-11 22:38:07'),(2,'NV-002','dieuduong1','$2y$10$FabN8Bysr6Nix7rtkxeaCOSSgIVKyodB.2nGF3bc3aVNjtVEV4osC','Điều dưỡng 1','DIEU_DUONG',7,'HOAT_DONG','2026-10-13 22:35:03','2026-10-11 22:38:07'),(3,'NV-003','giamdoc1','$2y$10$FabN8Bysr6Nix7rtkxeaCOSSgIVKyodB.2nGF3bc3aVNjtVEV4osC','Giám đốc bệnh viện','GIAM_DOC',NULL,'HOAT_DONG','2026-10-14 00:34:19','2026-10-11 22:38:07'),(4,'NV-004','bacsi1','$2y$10$FabN8Bysr6Nix7rtkxeaCOSSgIVKyodB.2nGF3bc3aVNjtVEV4osC','Bác sĩ 1','BAC_SI',7,'HOAT_DONG','2026-10-12 08:44:03','2026-10-11 22:38:07'),(8,NULL,'dieuduong2','$2y$10$dCsh4xvMVy15ncOrF0UdLu2FQDMF642asW8dGaFFvVi3AL.V/te46','điều dưỡng 2','DIEU_DUONG',NULL,'HOAT_DONG','2026-10-14 00:27:57','2026-10-13 19:32:33'),(9,NULL,'dieuduong3','$2y$10$5LTvgHTKo9UH1uvltaE1veYIu6pU8beLaKjaOWW2X.o7KqLHT/Y1S','điều dưỡng 3','DIEU_DUONG',NULL,'HOAT_DONG','2026-10-14 00:33:36','2026-10-13 19:32:48'),(10,NULL,'dieuduong4','$2y$10$asjv2etYtP/QLs9lDODIv.J2DeqeQw/Wj5pMlokUJtuuUqgR4z.Lu','điều dươngc 4','DIEU_DUONG',NULL,'HOAT_DONG',NULL,'2026-10-13 19:34:12'),(11,NULL,'dieuduong5','$2y$10$k1e3lg3KpPMs22cLPA0Xd.kBpNKkpfIBtqkfV0UMxmNvAW3J1lSuq','điều dưỡng 5','DIEU_DUONG',NULL,'HOAT_DONG',NULL,'2026-10-13 19:35:15'),(12,NULL,'dieuduong6','$2y$10$e3sKfH7oocRRdx8zW4FtJOzynbkA/B0V0tlsnbyYgLsBSB2g0g39O','điều dưỡng 6','DIEU_DUONG',NULL,'HOAT_DONG',NULL,'2026-10-13 19:35:36'),(13,NULL,'dieuduong7','$2y$10$W0vXjy.EYD4qMvyZqugpEO57hKljlb5WLQcEMdQcezxe5kU8nNkb6','điều dưỡng 7','DIEU_DUONG',NULL,'HOAT_DONG',NULL,'2026-10-13 19:36:41'),(14,NULL,'dieuduong8','$2y$10$9NJ2aQzUfnONy/UBFRoRguYS4msNpOi5Chr2rzVNTCvatxu7XVK3W','điều dưỡng 8','DIEU_DUONG',NULL,'HOAT_DONG',NULL,'2026-10-13 19:37:18');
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
INSERT INTO `phan_quyen` VALUES (1,'bao_cao',1,0,0,0,1,0),(1,'cap_nhat_trang_thai',1,1,1,0,1,0),(1,'cau_hinh',1,1,1,1,1,0),(1,'lich_truc',1,1,1,1,1,0),(1,'so_do_giuong',1,1,1,1,1,0),(1,'tiep_nhan_chuyen_giuong',1,1,1,0,1,0),(2,'Báo cáo thống kê',0,0,0,0,0,0),(2,'Cập nhật trạng thái giường',1,1,1,1,0,1),(2,'Cấu hình hệ thống',0,0,0,0,0,0),(2,'Phân công lịch trực',1,1,1,1,0,1),(2,'Quản lý danh mục',0,0,0,0,0,0),(2,'Sơ đồ giường bệnh',1,1,1,1,0,1),(2,'Tiếp nhận & chuyển giường',1,1,1,1,0,1),(3,'Báo cáo thống kê',1,1,1,1,0,1),(3,'Cập nhật trạng thái giường',0,0,0,0,0,0),(3,'Cấu hình hệ thống',0,0,0,0,0,0),(3,'Phân công lịch trực',0,0,0,0,0,0),(3,'Quản lý danh mục',0,0,0,0,0,0),(3,'Sơ đồ giường bệnh',1,0,0,0,0,0),(3,'Tiếp nhận & chuyển giường',0,0,0,0,0,0),(4,'Báo cáo thống kê',0,0,0,0,0,0),(4,'Cập nhật trạng thái giường',1,1,1,1,0,1),(4,'Cấu hình hệ thống',0,0,0,0,0,0),(4,'Phân công lịch trực',1,1,1,1,0,1),(4,'Quản lý danh mục',0,0,0,0,0,0),(4,'Sơ đồ giường bệnh',1,1,1,1,0,1),(4,'Tiếp nhận & chuyển giường',1,1,1,1,0,1),(8,'Báo cáo thống kê',0,0,0,0,0,0),(8,'Cập nhật trạng thái giường',1,1,1,1,0,1),(8,'Cấu hình hệ thống',0,0,0,0,0,0),(8,'Phân công lịch trực',1,1,1,1,0,1),(8,'Quản lý danh mục',0,0,0,0,0,0),(8,'Sơ đồ giường bệnh',1,1,1,1,0,1),(8,'Tiếp nhận & chuyển giường',1,1,1,1,0,1),(9,'Báo cáo thống kê',0,0,0,0,0,0),(9,'Cập nhật trạng thái giường',1,1,1,1,0,1),(9,'Cấu hình hệ thống',0,0,0,0,0,0),(9,'Phân công lịch trực',1,1,1,1,0,1),(9,'Quản lý danh mục',0,0,0,0,0,0),(9,'Sơ đồ giường bệnh',1,1,1,1,0,1),(9,'Tiếp nhận & chuyển giường',1,1,1,1,0,1),(10,'Báo cáo thống kê',0,0,0,0,0,0),(10,'Cập nhật trạng thái giường',1,1,1,1,0,1),(10,'Cấu hình hệ thống',0,0,0,0,0,0),(10,'Phân công lịch trực',1,1,1,1,0,1),(10,'Quản lý danh mục',0,0,0,0,0,0),(10,'Sơ đồ giường bệnh',1,1,1,1,0,1),(10,'Tiếp nhận & chuyển giường',1,1,1,1,0,1),(11,'Báo cáo thống kê',0,0,0,0,0,0),(11,'Cập nhật trạng thái giường',1,1,1,1,0,1),(11,'Cấu hình hệ thống',0,0,0,0,0,0),(11,'Phân công lịch trực',1,1,1,1,0,1),(11,'Quản lý danh mục',0,0,0,0,0,0),(11,'Sơ đồ giường bệnh',1,1,1,1,0,1),(11,'Tiếp nhận & chuyển giường',1,1,1,1,0,1),(12,'Báo cáo thống kê',0,0,0,0,0,0),(12,'Cập nhật trạng thái giường',1,1,1,1,0,1),(12,'Cấu hình hệ thống',0,0,0,0,0,0),(12,'Phân công lịch trực',1,1,1,1,0,1),(12,'Quản lý danh mục',0,0,0,0,0,0),(12,'Sơ đồ giường bệnh',1,1,1,1,0,1),(12,'Tiếp nhận & chuyển giường',1,1,1,1,0,1),(13,'Báo cáo thống kê',0,0,0,0,0,0),(13,'Cập nhật trạng thái giường',1,1,1,1,0,1),(13,'Cấu hình hệ thống',0,0,0,0,0,0),(13,'Phân công lịch trực',1,1,1,1,0,1),(13,'Quản lý danh mục',0,0,0,0,0,0),(13,'Sơ đồ giường bệnh',1,1,1,1,0,1),(13,'Tiếp nhận & chuyển giường',1,1,1,1,0,1),(14,'Báo cáo thống kê',0,0,0,0,0,0),(14,'Cập nhật trạng thái giường',1,0,1,0,0,0),(14,'Cấu hình hệ thống',0,0,0,0,0,0),(14,'Phân công lịch trực',1,0,0,0,0,0),(14,'Quản lý danh mục',0,0,0,0,0,0),(14,'Sơ đồ giường bệnh',1,0,0,0,0,0),(14,'Tiếp nhận & chuyển giường',1,1,1,0,0,0);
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
INSERT INTO `cau_hinh` VALUES ('canh_bao_qua_tai','0','Cảnh báo quá tải giường (1/0), dùng cho Module 3'),('dia_chi','TP. Cao Lãnh, Đồng Tháp','Địa chỉ'),('dinh_dang_ngay','DD/MM/YYYY','Định dạng ngày tháng'),('ghi_nhat_ky','1','Ghi nhật ký truy cập (1/0)'),('lich_sao_luu','NGAY','Lịch sao lưu: NGAY, 12GIO, TUAN, KHONG'),('ma_benh_vien','','Mã bệnh viện (BYT)'),('mui_gio','Asia/Ho_Chi_Minh','Múi giờ'),('phien_ban','2.4.1','Phiên bản hệ thống'),('so_ban_giu','30','Số bản sao lưu giữ lại'),('ten_benh_vien','Bệnh viện Đa khoa Tâm Trí Cao Lãnh','Tên bệnh viện'),('tu_dong_sao_luu','1','Bật sao lưu tự động (1/0)');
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

-- Dump completed on 2026-10-14  0:40:33
