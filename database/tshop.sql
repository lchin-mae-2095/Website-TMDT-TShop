-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th10 06, 2025 lúc 09:54 PM
-- Phiên bản máy phục vụ: 10.4.32-MariaDB
-- Phiên bản PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `tshop`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `quantity` int(11) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `cart`
--

INSERT INTO `cart` (`id`, `user_id`, `product_id`, `quantity`, `created_at`) VALUES
(25, 6, 8, 1, '2025-10-06 17:18:28'),
(27, 1, 17, 1, '2025-10-06 19:45:34');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `parent_id`, `created_at`) VALUES
(2, 'Quà Tặng', 'qu-t-ng', '', NULL, '2025-10-01 15:40:07'),
(3, 'Giày & Dép', 'giay-dep', NULL, NULL, '2025-10-01 15:40:07'),
(4, 'Thời trang', 'thoi-trang', NULL, NULL, '2025-10-01 15:40:07'),
(5, 'Thời trang Hè', 'thoi-trang-he', NULL, NULL, '2025-10-01 15:40:07'),
(6, 'Thời trang Đông', 'thoi-trang-dong', NULL, NULL, '2025-10-01 15:40:07'),
(7, 'Phụ kiện', 'phu-kien', NULL, NULL, '2025-10-01 15:40:07');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `customer_name` varchar(100) DEFAULT NULL,
  `customer_phone` varchar(20) DEFAULT NULL,
  `customer_email` varchar(100) DEFAULT NULL,
  `total` decimal(10,2) NOT NULL,
  `status` enum('pending','confirmed','shipped','delivered','cancelled') DEFAULT 'pending',
  `shipping_address` text DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `customer_name`, `customer_phone`, `customer_email`, `total`, `status`, `shipping_address`, `payment_method`, `notes`, `created_at`, `updated_at`) VALUES
(1, 5, 'Lê Chiến', '0876768888', 'chiendz@gmail.com', 600000.00, 'delivered', 'Thanh Hóa', 'cod', '', '2025-10-02 20:35:08', '2025-10-03 08:40:06'),
(2, 6, 'Adam Le', '0987654321', 'adam@gmail.com', 550000.00, 'delivered', '741 Nguyễn Khoái, Thanh Trì, Hoàng Mai, Hà Nội', 'banking', '', '2025-10-02 20:51:10', '2025-10-04 09:46:58'),
(3, 6, 'Adam Le', '0987654321', 'adam@gmail.com', 300000.00, 'shipped', '741 Nguyễn Khoái, Thanh Trì, Hoàng Mai, Hà Nội', 'banking', '', '2025-10-02 21:38:48', '2025-10-04 09:47:10'),
(4, 6, 'Adam Le', '0987654321', 'adam@gmail.com', 550000.00, 'cancelled', '741 Nguyễn Khoái, Thanh Trì, Hoàng Mai, Hà Nội', 'cod', '', '2025-10-03 07:33:25', '2025-10-03 07:38:46'),
(5, 5, 'Lê Chiến', '0876768888', 'chiendz@gmail.com', 739000.00, 'delivered', 'Thanh Hóa', 'banking', '', '2025-10-03 10:40:34', '2025-10-04 09:46:41'),
(6, 5, 'Lê Chiến', '0876768888', 'chiendz@gmail.com', 209000.00, 'shipped', 'Thanh Hóa', 'banking', '', '2025-10-03 17:54:45', '2025-10-04 09:46:47'),
(7, 6, 'Adam Le', '0987654321', 'adam@gmail.com', 199000.00, 'pending', '741 Nguyễn Khoái, Thanh Trì, Hoàng Mai, Hà Nội', 'cod', '', '2025-10-04 09:45:35', '2025-10-04 09:45:35'),
(8, 5, 'Lê Chiến', '0876768888', 'chiendz@gmail.com', 199000.00, 'confirmed', 'Thanh Hóa', 'cod', '', '2025-10-06 19:48:01', '2025-10-06 19:49:02');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_name` varchar(255) DEFAULT NULL,
  `quantity` int(11) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `subtotal` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `quantity`, `price`, `subtotal`) VALUES
(1, 1, 2, 'Thời trang nữ 02', 2, 300000.00, 600000.00),
(2, 2, 1, 'Thời trang nữ 01', 1, 550000.00, 550000.00),
(3, 3, 2, 'Thời trang nữ 02', 1, 300000.00, 300000.00),
(4, 4, 1, 'Thời trang nữ 01', 1, 550000.00, 550000.00),
(5, 5, 4, 'Áo Hoodie Nỉ 2 Lớp', 1, 189000.00, 189000.00),
(6, 5, 1, 'Thời trang nữ 01', 1, 550000.00, 550000.00),
(7, 6, 6, 'Thời trang nữ ', 1, 209000.00, 209000.00),
(8, 7, 5, 'Quần Jean ống rộng', 1, 199000.00, 199000.00),
(9, 8, 22, 'Nhẫn Bạc Mobius Nhẫn Trơn Phong Cách Hàn Quốc Basic Điều Chỉnh Kích Thước Cho Nam Và Nữ Tavi', 1, 199000.00, 199000.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `sale_price` decimal(10,2) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `stock` int(11) DEFAULT 0,
  `featured` tinyint(1) DEFAULT 0,
  `status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `image2` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `products`
--

INSERT INTO `products` (`id`, `name`, `slug`, `description`, `price`, `sale_price`, `image`, `category_id`, `stock`, `featured`, `status`, `created_at`, `image2`) VALUES
(1, 'Mũ NY phong cách', 'm-ny-phong-c-ch', 'Dân chơi sao thể thiếu\r\nHipHop\r\nDrill\r\n', 159000.00, 99000.00, '68e3f9547f72b_m-ny-phong-c-ch.jpg', 7, 68, 1, 1, '2025-10-01 15:40:07', '68e3f9547fa10_m-ny-phong-c-ch-2.jpg'),
(2, 'Quần Đùi Nam', 'qu-n-i-nam', 'Đẹp\r\nNgon\r\nRẻ\r\nChất Lượng', 129000.00, 99000.00, '68e3f9659266c_qu-n-i-nam.jpg', 5, 126, 0, 1, '2025-10-01 15:40:07', '68e3f965927f0_qu-n-i-nam-2.jpg'),
(3, 'Box Bất Ngờ', 'box-b-t-ng', 'THỬ VẬN MAY VỚI CÁC BOX QUÀ NGẪU NHIÊN DO SHOP TÙY CHỌN.\r\nMỗi Box đều có từ 2 sản phẩm trở lên, khách hàng may mắn sẽ được 4 sản phẩm ', 350000.00, 320000.00, '68e3f9779052a_box-b-t-ng.jpg', 2, 9, 1, 1, '2025-10-01 15:40:07', '68e3f9779068c_box-b-t-ng-2.jpg'),
(4, 'Áo Hoodie Nỉ 2 Lớp', 'o-hoodie-n-2-l-p', '', 249000.00, 189000.00, '68e3f94073de5_o-hoodie-n-2-l-p.jpg', 6, 10, 1, 1, '2025-10-01 18:54:13', '68e3f94073f41_o-hoodie-n-2-l-p-2.jpg'),
(5, 'Quần Jean ống rộng', 'qu-n-jean-ng-r-ng', 'NGON\r\nBỔ\r\nRẺ', 329000.00, 199000.00, '68e3f92d5567b_qu-n-jean-ng-r-ng.jpg', 4, 20, 1, 1, '2025-10-03 08:53:49', '68e3f92d55d50_qu-n-jean-ng-r-ng-2.jpg'),
(6, 'Áo Thun Unisex', 'o-thun-unisex', 'Vải cotton mát, hợp mùa thu , xuân, Nam-Nữ đều mặc được', 299000.00, 209000.00, '68e3f91b93fce_o-thun-unisex.jpg', 5, 58, 1, 1, '2025-10-03 09:19:54', '68e3f91b94191_o-thun-unisex-2.jpg'),
(7, 'Giày Da Nam Derby Chunky', 'gi-y-da-nam-derby-chunky', 'Đẹp , sang trọng, lịch sự. Đặc biệt là BỀN', 329000.00, 259000.00, '68e3f9078d3c8_gi-y-da-nam-derby-chunky.webp', 3, 99, 0, 1, '2025-10-04 11:43:25', '68e3f9078d679_gi-y-da-nam-derby-chunky-2.jpg'),
(8, 'Vòng Tay gỗ ', 'v-ng-tay-g', 'Rẻ như cho....\r\nnhưng phải mất tiền moo mới có.\r\nhheheehehe', 69000.00, 390000.00, '68e3f8f7e95d0_v-ng-tay-g.jpg', 7, 100, 1, 1, '2025-10-04 11:54:34', '68e3f8f7e9acc_v-ng-tay-g-2.jpg'),
(9, 'Box Bất Ngờ C2', 'box-b-t-ng-c2', 'THỬ VẬN MAY VỚI CÁC BOX QUÀ NGẪU NHIÊN DO SHOP TÙY CHỌN.\r\nMỗi Box đều có từ 2 sản phẩm trở lên, khách hàng may mắn sẽ được 4 sản phẩm ', 350000.00, 320000.00, '68e3f8ea2161e_box-b-t-ng-c2.jpg', 2, 7, 0, 1, '2025-10-04 11:56:35', '68e3f8ea217ca_box-b-t-ng-c2-2.jpg'),
(10, 'Box Bất Ngờ C3', 'box-b-t-ng-c3', 'THỬ VẬN MAY VỚI CÁC BOX QUÀ NGẪU NHIÊN DO SHOP TÙY CHỌN.\r\nMỗi Box đều có từ 2 sản phẩm trở lên, khách hàng may mắn sẽ được 4 sản phẩm ', 350000.00, 320000.00, '68e3f8dcc4659_box-b-t-ng-c3.jpg', 2, 9, 0, 1, '2025-10-04 11:57:05', '68e3f8dcc52b7_box-b-t-ng-c3-2.jpg'),
(11, 'Quần Ống Rộng Parachute Harem Vải kaki - Vintage Quần Dài kaki Cao Cấp nam nữ', 'qu-n-ng-r-ng-parachute-harem-v-i-kaki-vintage-qu-n-d-i-kaki-cao-c-p-nam-n', '✅THÔNG TIN SẢN PHẨM : Quần Ống Rộng Parachute Harem Vải Nhăn Quần Thụng Vintage Quần Dài kaki Cao Cấp nam nữ\r\n\r\n????Quần ống rộng nam nữ phong cách quần ống suông dáng quần túi hộp đường phố 2025 này sẽ giúp bạn dể phối đồ cho dù bạn phối với loại áo nào hay màu nào cũng hợp, đó là lí do mà mẫu quần này rất được đại đa số khách hàng chọn lựa và làm mưa làm gió trên thi trường thời trang', 199000.00, 159000.00, '68e4144369640_qu-n-ng-r-ng-parachute-harem-v-i-kaki-vintage-qu-n-d-i-kaki-cao-c-p-nam-n.jpg', 4, 52, 0, 1, '2025-10-06 19:10:59', '68e414436a062_qu-n-ng-r-ng-parachute-harem-v-i-kaki-vintage-qu-n-d-i-kaki-cao-c-p-nam-n-2.jpg'),
(12, 'Quần dài Kẻ Sọc ống rộng lưng chun dây rút vải kate form suông màu đen V2 FAFIC STUDIO', 'qu-n-d-i-k-s-c-ng-r-ng-l-ng-chun-d-y-r-t-v-i-kate-form-su-ng-m-u-en-v2-fafic-studio', 'Chất liệu: vải kate mềm, thoáng mát \r\n\r\nLần đầu đem về chỉ nên xả với nước xả vải rồi phơi khô.\r\n\r\nPhân loại màu trước khi giặt.\r\n\r\nLộn mặt trái sản phẩm ra ngoài.\r\n\r\nKhông sử dụng các hoá chất tẩy để giặt.\r\n\r\nKhi phơi hãy chọn nơi thoáng mát, có ánh nắng vừa phải.\r\n\r\nKhi cất trong tủ phải cẩn thận, tránh gấp nếp nếu không sẽ làm nhăn vải.', 239000.00, 189000.00, '68e414c3247bc_qu-n-d-i-k-s-c-ng-r-ng-l-ng-chun-d-y-r-t-v-i-kate-form-su-ng-m-u-en-v2-fafic-studio.jpg', 4, 74, 0, 1, '2025-10-06 19:13:07', '68e414c324938_qu-n-d-i-k-s-c-ng-r-ng-l-ng-chun-d-y-r-t-v-i-kate-form-su-ng-m-u-en-v2-fafic-studio-2.jpg'),
(13, 'Quần tây nam ống rộng cạp cao xếp ly, quần âu dáng suông đứng hách dáng, chất vải lụa cao cấp', 'qu-n-t-y-nam-ng-r-ng-c-p-cao-x-p-ly-qu-n-u-d-ng-su-ng-ng-h-ch-d-ng-ch-t-v-i-l-a-cao-c-p', 'Quần tây nam ống rộng cạp cao xếp ly, quần âu dáng suông đứng hách dáng, chất vải lụa cao cấp JONATO - J029\r\n\r\n\r\n\r\nTHÔNG TIN SẢN PHẨM\r\n- Chất liệu: Lụa cotton mềm nhẹ, thoáng mát\r\n- Loại quần: Quần tây, quần âu dáng rộng\r\n\r\n\r\n\r\n- Kiểu dáng: Xếp 2 ly trẻ trung, dáng suông rộng\r\n- Màu sắc: Đen, Trắng, Be\r\n- Thích hợp 4 mùa\r\n Phom dáng đơn giản, không quá kén dáng người mặc là một trong những yếu tố giúp bộ trang phục này luôn hợp thời trang với phong cách hiện đại.\r\n-  Bộ thời trang có màu sắc thanh lịch cùng chất liệu cao cấp là một gợi ý hoàn hảo cho các quý khách theo đuổi vẻ đẹp sang trọng, tinh tế.\r\n- Chất liệu vải lụa co giãn nhẹ giúp thoải mái trong mọi hoạt động, vải mềm mịn, không nhăn, không bai màu, ít xù lông, ít bám bụi, giữ dáng không bai.', 239000.00, 199000.00, '68e415573e5a2_qu-n-t-y-nam-ng-r-ng-c-p-cao-x-p-ly-qu-n-u-d-ng-su-ng-ng-h-ch-d-ng-ch-t-v-i-l-a-cao-c-p.jpg', 4, 62, 0, 1, '2025-10-06 19:15:35', '68e415573e6d6_qu-n-t-y-nam-ng-r-ng-c-p-cao-x-p-ly-qu-n-u-d-ng-su-ng-ng-h-ch-d-ng-ch-t-v-i-l-a-cao-c-p-2.jpg'),
(14, 'Áo Sơ Mi Trơn Tay Dài Nam Nữ Hàn Quốc Local Brand ', 'o-s-mi-tr-n-tay-d-i-nam-n-h-n-qu-c-local-brand', 'Áo sơ mi luôn là một item hot hit trong tủ đồ của các bạn trẻ đam mê thời trang. Hiện nay có rất nhiều sản phẩm bán chạy như: áo sơ mi nhung tăm, áo sơ mi kaki, áo sơ mi lụa hàn, áo sơ mi đũi,....Với sự đột phá mới, sản phẩm được làm từ chất liệu cotton oxford siêu mới, hoàn thiện từ đường chỉ may và hình ảnh sản phẩm cho khách một trải nghiệm siêu thích. Sau sự thành công của chất liệu kẻ sọc oxford, năm 2024 shop đã cho ra mắt thêm sản phẩm trơn oxford đáp ứng hơn nữa mọi nhu cầu ăn mặc của khách hàng. Đơn giản để có thể mặc và phối đồ trong rất nhiều dịp: đi học, đi chơi, đi sự kiện, dã ngoại... Hơn nữa, sản phẩm còn có thể làm quà tặng cho bạn bè , cho người yêu , cho đồng nghiệp cũng hết sức tuyệt vời.\r\n1. Thông tin sản phẩm: \r\n- Tên sản phẩm: Áo Sơ Mi Tay Dài Trơn Oxford\r\n- Mã sản phẩm: KAT019\r\n- Chất liệu: Oxford là sự kết hợp xen kẽ giữa sợi pha polyester và sợi bông\r\n- Form: Oversize\r\n- Màu sắc: Trắng, Hồng, Xanh\r\n- Công dụng: mặc ở nhà, mặc đi chơi hoặc khi vận động thể thao\r\n2. Hướng dẫn sử dụng \r\n- Sản phẩm thích hợp giặt tay hoặc giặt máy (Với lần đầu nên giặt tay)\r\n- Không giặt cùng quần áo tối màu, quần áo bị phai.\r\n- Phơi trên giàn, hoặc vắt ngang áo qua dây phơi\r\n- Không dùng hoặc ngâm áo với chất tẩy\r\n- Giặt xong phải vắt và phơi luôn\r\n-  Đối với quần áo có in hoặc thêu hình nên lộn trái sản phẩm trước khi giặt để bảo quản hình in/ thêu tốt hơn.', 189000.00, 149000.00, '68e415ef426a1_o-s-mi-tr-n-tay-d-i-nam-n-h-n-qu-c-local-brand.jpg', 4, 67, 0, 1, '2025-10-06 19:18:07', '68e415ef42855_o-s-mi-tr-n-tay-d-i-nam-n-h-n-qu-c-local-brand-2.jpg'),
(15, 'Áo Sơ Mi Kẻ Sọc Oxford Thêu Morpheus Local Brand, Áo Sơ Mi Tay Ngắn, Áo Sơ Mi Tay Dài Oxford Nam Nữ Form Rộng Unisex Hàn', 'o-s-mi-k-s-c-oxford-th-u-morpheus-local-brand-o-s-mi-tay-ng-n-o-s-mi-tay-d-i-oxford-nam-n-form-r-ng-unisex-h-n', 'Danh Mục\r\nShopee\r\nicon arrow right\r\nThời Trang Nam\r\nicon arrow right\r\nÁo\r\nicon arrow right\r\nÁo Sơ Mi\r\nThương hiệu\r\nMorpheus\r\nDáng kiểu áo\r\nRộng\r\nCổ áo\r\nCổ sơ mi\r\nKiểu cổ áo\r\nCó nút\r\nPhong cách\r\nCơ bản\r\nTall Fit\r\nCó\r\nĐịa chỉ tổ chức chịu trách nhiệm sản xuất\r\nĐang cập nhật\r\nXuất xứ\r\nViệt Nam\r\nKiểu cổ tay áo\r\nBarrel Cuff\r\nChất liệu\r\nCotton\r\nMẫu\r\nSọc\r\nDịp\r\nHằng Ngày', 179000.00, 159000.00, '68e41674cec9f_o-s-mi-k-s-c-oxford-th-u-morpheus-local-brand-o-s-mi-tay-ng-n-o-s-mi-tay-d-i-oxford-nam-n-form-r-ng-unisex-h-n.jpg', 5, 25, 1, 1, '2025-10-06 19:20:20', '68e41674cee27_o-s-mi-k-s-c-oxford-th-u-morpheus-local-brand-o-s-mi-tay-ng-n-o-s-mi-tay-d-i-oxford-nam-n-form-r-ng-unisex-h-n-2.jpg'),
(16, ' Dép sục cross bape màu đen làm từ EVA cao cấp, êm chân và thoáng khí', 'd-p-s-c-cross-bape-m-u-en-l-m-t-eva-cao-c-p-m-ch-n-v-tho-ng-kh', 'Dép Sục Cross Babe Đen\r\n\r\n✨ Thiết kế thời trang: Dép sục cross babe đen, lý tưởng cho những chuyến đi biển. Màu đen tinh tế, phù hợp với mọi phong cách.\r\n\r\nChất liệu EVA cao cấp: Dép được làm từ EVA, mang lại cảm giác êm chân và thoáng khí. Bạn sẽ cảm thấy thoải mái trong suốt cả ngày.\r\n\r\n✨ Sử dụng tiện lợi: Sản phẩm này là lựa chọn hoàn hảo cho những ai yêu thích sự đơn giản mà vẫn muốn có đôi dép đi biển chất lượng. Đơn giản nhưng không kém phần sang trọng.', 319000.00, 259000.00, '68e416ddced97_d-p-s-c-cross-bape-m-u-en-l-m-t-eva-cao-c-p-m-ch-n-v-tho-ng-kh.jpg', 3, 123, 0, 1, '2025-10-06 19:22:05', '68e416ddcefb2_d-p-s-c-cross-bape-m-u-en-l-m-t-eva-cao-c-p-m-ch-n-v-tho-ng-kh-2.jpg'),
(17, 'Giày _AF1 trắng nam nữ, Giày thể thao nam nữ bản cao cấp full bill boxx', 'gi-y-af1-tr-ng-nam-n-gi-y-th-thao-nam-n-b-n-cao-c-p-full-bill-boxx', 'Giày Thể Thao Nam Nữ Quỳnh Như AF1 Air Force 1 Trắng Full Box Bill Hộp Chống Móp Chuẩn\r\n\r\nNHỚ GIÃM 1 SIZE NHA Ạ!!!\r\n\r\nGIÀY SNEAKER - GIÀY NAM NỮ CỰC HOT HIT NHẤT\r\n\r\n* ????????????̂???????? ???????????? ????????̉???? ????????????̂̉???? :\r\n\r\n Giày thể thao với chất liệu co giãn linh hoạt .Dáng giày sneaker, Đế cao 3-4 phân, dáng thể thao năng động.\r\n\r\n- Nhẹ, êm chân, lên dáng cực kì sport \r\n\r\n- Shop cập nhật mẫu mới liên tục,hãy bấm follow shop để được trải nghiệm sản phẩm mới nhất nhé\r\n\r\nGiay thể thao thiết kế chất lượng , đường chỉ sắc nét, hàng fullbox, không lo mất form dáng \r\n\r\n- Hỗ trợ đổi size nếu không vừa, tuy nhiên KH nên đọc kỹ bảng size để đỡ mất công đổi nha\r\n\r\n   * ????????̛????̛́???????? ????????̂̃???? ????????̛̉ ????????̣???????? :\r\n\r\n- Không giặt tẩy bằng các chất tẩy rửa mạnh, có thể dùng ( vỏ chuối, sữa tươi , giấm... )\r\n\r\n- Không ngâm nước quá lâu\r\n\r\n- Với các sàn phẩm sáng màu, nên vệ sinh thường xuyên \r\n\r\n- Tránh cất giữ giày khi còn ướt, ẩm..\r\n\r\n* ????????̉???? ????????̀???????? ????????̀ ???????????????? :\r\n\r\nTrong 7 ngày kể từ khi nhận được sản phẩm \r\n\r\n-  Nếu sản phẩm sai mẫu mã, bị lỗi..., quý khách sẽ được miễn phí hoàn toàn cước đổi trả sản phẩm khác.\r\n\r\n-  Hỗ trợ đổi size ( đối với mẫu còn size ),hỗ trợ đổi mẫu \r\n\r\n-  1 sản phẩm, chỉ được đổi trả 1 lần duy nhất.\r\n\r\n* SHOP CAM KẾT\r\n\r\n- Về sản phẩm : Hình ,video shop tự chụp ,hàng thật như hình 99% còn 1% là do shop quá đẹp gái hihi..\r\n\r\n- Về giá cả : shop chuyên buôn số luộng lớn nên chi phí giày sẽ là SIÊU RẺ nhé. \r\n\r\n-Về dịch vụ : luôn hỗ trợ KH chu đáo ,cố gắng trả lời hết những thắc mắc xoay quanh giày ạ.\r\n\r\n-Thời gian chuẩn bị giày : hàng shop có sẵn ,thời gian chuẩn bị nhanh nhất có thể .\r\n\r\n\r\n\r\n    * LƯU Ý KHI MUA GIÀY :\r\n\r\n- Màu của giày thể thao có thể sẽ chênh lệch thực tế một phần nhỏ ,do ảnh hưởng của độ lệch màu của ánh sáng nhưng vẫn đảm bảo rất chất lượng .\r\n\r\n-Shop chỉ giải quyết những khiếu nại của KH khi có bằng chứng rõ ràng ( quay video khi nhận hàng bóc hàng ,phiếu giao hàng bên shop )\r\n\r\n*LỜI MUỐN NÓI :\r\n\r\n-Cảm ơn các bạn rất nhiều đã đến với chúng tôi .Sau khi nhận giày xong nếu có vấn đề nào bạn chưa hài lòng làm ơn hãy liên hệ ngay với chúng tôi để được hỗ trợ ,giải quyết .Các bạn hãy vui lòng dành chút thời gian đánh giá sản phẩm để shop có động lực chăm sóc các bạn tốt hơn nữa nhé ạ .', 1290000.00, 899000.00, '68e41746babe9_gi-y-af1-tr-ng-nam-n-gi-y-th-thao-nam-n-b-n-cao-c-p-full-bill-boxx.jpg', 3, 23, 1, 1, '2025-10-06 19:23:50', '68e41746bae2c_gi-y-af1-tr-ng-nam-n-gi-y-th-thao-nam-n-b-n-cao-c-p-full-bill-boxx-2.jpg'),
(18, 'Giày Thể Thao AD Samba OG White Trắng Sọc Đen Phong Cách Cổ điển Vintage Phù Hợp Cả Nam Và Nữ', 'gi-y-th-thao-ad-samba-og-white-tr-ng-s-c-en-phong-c-ch-c-i-n-vintage-ph-h-p-c-nam-v-n', '\"AD Samba OG\" là một loại giày thể thao của AD. Giày này thường có thiết kế cổ điển và phong cách, được phát triển từ những năm 1950 và trở thành một biểu tượng trong làng giày thể thao. Dưới đây là một số thông tin cơ bản về giày AD Samba OG:\r\n\r\n1. Thiết kế: Giày AD Samba OG thường có phần trên bằng da hoặc da tổng hợp, với các đường may chéo và ba sọc màu trắng đi kèm với logo AD. Đế giày thường được làm từ cao su, cung cấp độ bám và độ bền.\r\n\r\n2. Phong cách: Giày Samba OG thường có phong cách retro và phù hợp với cả nam và nữ. Chúng thường được sử dụng trong thời trang hàng ngày hoặc để thể hiện phong cách thể thao.\r\n\r\n3. Màu sắc: Samba OG có sẵn trong nhiều màu sắc khác nhau, nhưng màu đen và trắng là hai màu phổ biến nhất. Tùy thuộc vào phiên bản cụ thể, bạn có thể tìm thấy các biến thể với màu sắc khác nhau.\r\n\r\n4. Sử dụng: Giày AD Samba OG thường được sử dụng cho các hoạt động thể thao như bóng đá và cầu lông, nhưng cũng có thể được mang trong các hoàn cảnh khác nhau như thời trang hàng ngày.\r\n\r\n5. Lịch sử: Giày Samba ban đầu được thiết kế để sử dụng trong bóng đá trong thế kỷ 20 và đã trải qua nhiều biến đổi thiết kế trong suốt nhiều thập kỷ.', 839000.00, 739000.00, '68e417aa54d8b_gi-y-th-thao-ad-samba-og-white-tr-ng-s-c-en-phong-c-ch-c-i-n-vintage-ph-h-p-c-nam-v-n.jpg', 3, 17, 0, 1, '2025-10-06 19:25:30', '68e417aa54f4e_gi-y-th-thao-ad-samba-og-white-tr-ng-s-c-en-phong-c-ch-c-i-n-vintage-ph-h-p-c-nam-v-n-2.jpg'),
(19, 'Áo khoác bomber da unisex chống gió chống nước siêu ngầu năng động và thời trangáo gió', 'o-kho-c-bomber-da-unisex-ch-ng-gi-ch-ng-n-c-si-u-ng-u-n-ng-ng-v-th-i-trang-o-gi', '????????Chúng tôi giao hàng từ Hà Nội. Hãy đánh dấu trang và theo dõi chúng tôi để được ưu tiên giao hàng. Chúng tôi có rất nhiều kiểu dáng và mẫu mã mới, vì vậy hãy ghé thăm chúng tôi thường xuyên nhé!????\r\nNếu bạn thích, hãy đánh dấu trang và theo dõi chúng tôi!????\r\nKiểu dáng: Rộng rãi\r\nGiới tính: Unisex\r\nPhong cách thời trang: Thoải mái, đơn giản, phong cách đường phố, cổ điển\r\n*Lưu ý: Do màn hình và điều kiện ánh sáng khác nhau, màu sắc thực tế của sản phẩm có thể chênh lệch khoảng 3-5%.\r\n• Nếu bạn gặp bất kỳ vấn đề nào liên quan đến sản phẩm, vui lòng không vội vàng để lại đánh giá. Thay vào đó, hãy liên hệ với cửa hàng. Chúng tôi sẽ giải quyết mọi vấn đề của bạn và mang đến cho bạn trải nghiệm mua sắm tích cực. Chúng tôi cũng sẽ xử lý mọi vấn đề theo cách làm bạn hài lòng.\r\n• Đánh dấu trang và theo dõi chúng tôi để được ưu tiên giao hàng', 219000.00, 189000.00, '68e4194e2f0d3_o-kho-c-bomber-da-unisex-ch-ng-gi-ch-ng-n-c-si-u-ng-u-n-ng-ng-v-th-i-trang-o-gi.jpg', 6, 35, 0, 1, '2025-10-06 19:32:30', '68e4194e2f3dc_o-kho-c-bomber-da-unisex-ch-ng-gi-ch-ng-n-c-si-u-ng-u-n-ng-ng-v-th-i-trang-o-gi-2.jpg'),
(20, 'Áo Khoác Jeans Denim Jacket Unisex Form Rộng', 'o-kho-c-jeans-denim-jacket-unisex-form-r-ng', 'Chiều dài áo khoác ngoài\r\nDài\r\nĐịa chỉ tổ chức chịu trách nhiệm sản xuất\r\nĐang cập nhật\r\nChiều dài áo\r\nDài\r\nChất liệu\r\nDenim\r\nMẫu\r\nTrơn\r\nChiều dài tay áo\r\nDài tay\r\nRất lớn\r\nCó\r\nPhong cách\r\nThể thao, Hàn Quốc, Đường phố\r\nTên tổ chức chịu trách nhiệm sản xuất\r\nĐang cập nhật\r\nXuất xứ\r\nViệt Nam\r\nMùa\r\nBốn Mùa\r\nKiểu nút\r\nKhoá Kéo', 259000.00, 219000.00, '68e419c356366_o-kho-c-jeans-denim-jacket-unisex-form-r-ng.jpg', 6, 54, 0, 1, '2025-10-06 19:34:27', '68e419c3564c8_o-kho-c-jeans-denim-jacket-unisex-form-r-ng-2.webp'),
(21, 'QUẦN DÀI NỈ ỐNG RỘNG PRIVATE CLUB UNISEX', 'qu-n-d-i-n-ng-r-ng-private-club-unisex', 'QUẦN DÀI NỈ ỐNG RỘNG PRIVATE CLUB UNISEX EMPTI.CLUB QD-011\r\n\r\n✔️ 1. THÔNG TIN SẢN PHẨM: \r\n\r\nChất liệu: \r\n\r\n-	VẢI NỈ ÉP HÀN: dày dặn, mịn, đứng form, không nhăn, tôn dáng, và dễ phối đồ\r\n\r\n-	Chất vải có độ co dãn, mặc thoải mái, phù hợp cân nặng từ 40kg-85kg\r\n\r\nQUẦN DÀI NỈ ỐNG RỘNG PRIVATE CLUB UNISEX EMPTI.CLUB QD-011 JUSTFORFUN\r\n\r\n✔️ 2. BẢNG SIZE CHI TIẾT: (sai số cho phép 1-2cm)\r\n\r\n\r\n\r\n-Size S: Dài quần 95cm, Rộng ống 30.5cm\r\n\r\n-Size M: Dài quần 97cm, Rộng ống 31.5cm \r\n\r\n-Size L: Dài quần 99cm, Rộng ống 32.5cm\r\n\r\n-Size XL: Dài quần 101cm, Rộng ống 33.5cm\r\n\r\n-Size XXL: Dài quần 103cm, Rộng ống 34.5cm\r\n\r\n✔️ 3. BẢNG SIZE THAM KHẢO: Tương đối, phù hợp với 80-90% khách hàng. Các bạn iu có thể nhắn tin cho EMPTI chiều cao & cân nặng để EMPTI tư vấn cho bạn nhé ạ ❤️ \r\n\r\n-Size S: dưới 50kg, cao dưới 1m55\r\n\r\n-Size M: dưới 58kg, cao dưới 1m60\r\n\r\n-Size L: dưới 65kg, cao dưới 1m65\r\n\r\n-Size XL: dưới 75kg, cao dưới 1m75\r\n\r\n-Size XXL: dưới 85kg, cao dưới 1m8\r\n\r\nNotes: Mẫu quần này có thể mặc TRÊN RÚN hoặc DƯỚI RÚN đều đẹp => Tùy vào sở thích của các bạn mà có thể tăng size ạ\r\n\r\n\r\n\r\n\r\n\r\n✔️ 4. HƯỚNG DẪN SỬ DỤNG SẢN PHẨM:\r\n\r\n-Lần đầu đem về chỉ nên xả với nước mát rồi phơi khô.\r\n\r\n-Không giặt máy trong 2 tuần đầu sau khi mặc.\r\n\r\n-Phân loại màu trước khi giặt\r\n\r\n-Lộn mặt trái sản phẩm ra ngoài\r\n\r\n- Không đổ trực tiếp bột giặt/ nước giặt/ nước xả lên quần áo => sẽ khiến quần áo bị mất màu liền\r\n\r\n- Không sử dụng nước nóng để giặt đồ\r\n\r\n- Không ngâm quần áo với nước xả vải quá 15 phút. (Sản phẩm mới nên được giặt bằng nước thường trong 2-3 lần đầu sử dụng ạ)\r\n\r\n-Chú ý phơi trong bóng râm, tránh tiếp xúc trực tiếp dưới ánh nắng mặt trời', 159000.00, 129000.00, '68e41a483dd73_qu-n-d-i-n-ng-r-ng-private-club-unisex.jpg', 6, 78, 0, 1, '2025-10-06 19:36:40', '68e41a483df97_qu-n-d-i-n-ng-r-ng-private-club-unisex-2.jpg'),
(22, 'Nhẫn Bạc Mobius Nhẫn Trơn Phong Cách Hàn Quốc Basic Điều Chỉnh Kích Thước Cho Nam Và Nữ Tavi', 'nh-n-b-c-mobius-nh-n-tr-n-phong-c-ch-h-n-qu-c-basic-i-u-ch-nh-k-ch-th-c-cho-nam-v-n-tavi', '???? BẠN NÊN CHỌN MUA SẢN PHẢM CỦA TAVI STUDIO VÌ:\r\n\r\n1/ SỰ TÔN TRỌNG KHÁCH HÀNG\r\n\r\n-Với châm ngôn “Cho đi nhiều hơn mong đợi” TAVI sẽ luôn mang đến cho bạn những sản phẩm tốt nhất với giá cạnh tranh, sẵn sàng hỗ trợ nếu đơn hàng có vấn đề phát sinh. TAVI bày tỏ sự tôn trọng khách hàng tuyệt đối thông qua các sản phẩm chất lượng trao đến tay khách hàng.\r\n\r\n2/ GIÁ TRỊ SẢN PHẨM\r\n\r\n- Thời trang là khía cạnh dễ nhất để giới trẻ thể hiện tính thẩm mỹ của cá nhân qua cách phối đồ, chọn trang phục thế nào cho phù hợp. Không chỉ quần áo, phụ kiện cũng phần nào phản ánh nên chất riêng của mỗi người. Với mỗi phụ kiện tại Tavi dù đơn giản nhưng không hề bình thường, trái lại sẽ đem đến cho bạn một vẻ ngoài trông rất ngầu và cá tính. Qua đó, nó sẽ làm bạn nổi bật hơn và mang màu sắc riêng biệt cá nhân, giúp phong cách thời trang của bạn hoàn chỉnh hơn.\r\n\r\n- Các sản phẩm tại TAVI đều làm từ chất liệu titan cao cấp, cứng hơn inox thông thường, không bị móp méo, không bị ăn mòn, không xỉn màu theo thời gian.\r\n\r\n3/ TRÁCH NHIỆM CỦA TAVI\r\n\r\n- TAVI cam kết đổi sản phẩm mới hoặc HOÀN TRẢ 100% giá trị sản phẩm trong các trường hợp sau:\r\n\r\n+ Không quá 7 ngày từ khi nhận hàng\r\n\r\n+ Sản phẩm vẫn còn mới, chưa qua sử dụng.\r\n\r\n+ Có các lỗi do nhà sản xuất, đơn vị vận chuyển.\r\n\r\n ( khuyến khích bạn nên quay video khi unbox/ khui hàng để có cơ sở làm bằng chứng đổi trả', 290000.00, 199000.00, '68e41b08b5a74_nh-n-b-c-mobius-nh-n-tr-n-phong-c-ch-h-n-qu-c-basic-i-u-ch-nh-k-ch-th-c-cho-nam-v-n-tavi.jpg', 7, 323, 0, 1, '2025-10-06 19:39:52', '68e41b08b5bc2_nh-n-b-c-mobius-nh-n-tr-n-phong-c-ch-h-n-qu-c-basic-i-u-ch-nh-k-ch-th-c-cho-nam-v-n-tavi-2.jpg');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `role` enum('user','admin') DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`, `phone`, `address`, `role`, `created_at`) VALUES
(1, 'admin', 'lchin@cshop.com', 'lchin@cshop.com', 'Quản trị viên', NULL, NULL, 'admin', '2025-10-01 15:40:07'),
(5, 'chiến đẹp trai', 'chiendz@gmail.com', 'chiendz@gmail.com', 'Lê Chiến', '0876768888', 'Thanh Hóa', 'user', '2025-10-02 16:47:31'),
(6, 'Adam', 'adam@gmail.com', '12341234', 'Adam Le', '0987654321', '741 Nguyễn Khoái, Thanh Trì, Hoàng Mai, Hà Nội', 'user', '2025-10-02 20:50:40');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Chỉ mục cho bảng `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Chỉ mục cho bảng `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Chỉ mục cho bảng `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Chỉ mục cho bảng `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `category_id` (`category_id`);

--
-- Chỉ mục cho bảng `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT cho bảng `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT cho bảng `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT cho bảng `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT cho bảng `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT cho bảng `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Các ràng buộc cho bảng `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Các ràng buộc cho bảng `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Các ràng buộc cho bảng `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
