# BQK Tech Store — E-Commerce Platform (WooCommerce + Custom Plugin)

Website Thương mại Điện tử bán thiết bị công nghệ & gia dụng thông minh được xây dựng trên nền tảng **WordPress + WooCommerce**, kết hợp **Custom Plugin (`bqk-ecommerce-suite`)** viết theo hướng đối tượng (OOP) và **Child Theme (`neom-dark`)** tuỳ biến giao diện Dark Mode.

---

## Tính năng kỹ thuật nổi bật

### 1. Custom Plugin: `bqk-ecommerce-suite`
Tách hoàn toàn logic nghiệp vụ ra khỏi theme vào plugin riêng tại [`wp-content/plugins/bqk-ecommerce-suite/`](wp-content/plugins/bqk-ecommerce-suite):
* **Trang cấu hình WP Admin (Settings API)**:
  * Menu **WooCommerce → BQK TMĐT** (`manage_woocommerce` capability, `register_setting` + `sanitize_settings` làm sạch dữ liệu đầu vào).
  * Cấu hình linh hoạt ngân hàng VietQR (mã ngân hàng, số tài khoản, tên chủ tài khoản, mẫu QR), bật/tắt & đặt ngưỡng giới hạn COD, bật/tắt tối ưu hiển thị vận chuyển.
* **Dynamic VietQR Payment & Copy UX**:
  * Tự động sinh mã **VietQR động** qua `img.vietqr.io` trên trang cảm ơn sau đặt hàng (`woocommerce_thankyou_bacs`), điền sẵn số tiền và nội dung chuyển khoản `DH<order_number>`.
  * Tách CSS/JS riêng (`assets/css/vietqr.css`, `assets/js/vietqr.js`), chỉ enqueue ở trang xác nhận đơn hàng, kèm nút sao chép nhanh số tiền & nội dung.
* **Checkout & Shipping Rules**:
  * **Giới hạn COD**: Tự động ẩn phương thức Thanh toán khi nhận hàng (`cod`) khi tổng giỏ hàng vượt ngưỡng cấu hình (mặc định `2.000.000đ`), tương thích cả Classic Checkout và WooCommerce Blocks Store API.
  * **Tối ưu vận chuyển**: Tự động ẩn phương thức Đồng giá (`flat_rate`) khi đơn đủ điều kiện Miễn phí vận chuyển (`free_shipping` từ `500.000đ`), vẫn giữ lại Nhận tại cửa hàng (`local_pickup`).
* **REST API Endpoints (`bqk/v1`)**:
  * `GET /wp-json/bqk/v1/health` — Kiểm tra trạng thái plugin và cấu hình rule đang bật.
  * `GET /wp-json/bqk/v1/orders/{id}/vietqr?key={order_key}` — Trả về JSON thông tin VietQR của đơn hàng (bảo vệ bằng `order_key` thông qua `hash_equals` hoặc quyền `manage_woocommerce`).

### 2. Child Theme: `neom-dark`
Tuỳ biến giao diện Dark Mode tại [`wp-content/themes/neom-dark/`](wp-content/themes/neom-dark) (kế thừa `neom-blog`):
* Responsive Product Grid, Product Card hiển thị mô tả ngắn, đánh giá sao, nhãn giảm giá (`woocommerce/content-product.php`).
* Responsive Search Result layout (`template-pages/content/content-search.php`).
* Sticky Header & Navigation 2 hàng tự động tách danh mục sản phẩm bằng class `menu-item-object-product_cat` (không phụ thuộc cứng ID menu).

### 3. Dữ liệu & Nghiệp vụ cửa hàng mẫu
* `53` sản phẩm công nghệ (Laptop, Điện thoại & Tablet, Thiết bị âm thanh, Đồng hồ thông minh, Phụ kiện & Gia dụng, kèm sản phẩm biến thể và sản phẩm số PDF).
* `4` mã giảm giá (`chaoban10`, `he50k`, `SIEURE20`, `freeship`).
* Bộ trang chính sách & tin tức hoàn chỉnh.

---

## Cấu trúc thư mục được quản lý trên Git

```text
.
├── wp-content/
│   ├── plugins/
│   │   └── bqk-ecommerce-suite/       # Custom OOP WooCommerce Plugin
│   │       ├── bqk-ecommerce-suite.php
│   │       ├── includes/
│   │       │   ├── class-settings.php
│   │       │   ├── class-checkout-rules.php
│   │       │   └── class-vietqr.php
│   │       └── assets/
│   │           ├── css/vietqr.css
│   │           └── js/vietqr.js
│   └── themes/
│       └── neom-dark/                 # Child Theme Dark Mode
├── database/
│   └── shoptmdt-seed.sql              # Database mẫu (đã làm sạch thông tin nhạy cảm)
├── tests/
│   └── run.php                        # Unit test cho Settings, Checkout Rules, VietQR
├── .htaccess                          # Rewrite rule chuẩn WordPress (không hardcode thư mục)
├── .gitignore                         # Loại trừ WP core, plugin bên thứ 3, wp-config.php, logs
├── wp-config-sample.php               # Mẫu cấu hình WordPress
└── README.md
```

---

## Hướng dẫn cài đặt chạy Local (XAMPP)

1. **Chuẩn bị WordPress & Plugin nền**:
   * Cài đặt WordPress + các plugin: `WooCommerce`, `WPForms Lite`, `WP Mail SMTP` và theme cha `Neom Blog` vào thư mục web (ví dụ `htdocs/shoptmdt`).
   * Copy code từ repo này ghi đè vào thư mục dự án.
2. **Import Database mẫu**:
   * Tạo database MySQL mới tên `wp_shoptmdt` (`utf8mb4_unicode_ci`).
   * Import file [`database/shoptmdt-seed.sql`](database/shoptmdt-seed.sql).
3. **Cấu hình `wp-config.php`**:
   * Copy `wp-config-sample.php` thành `wp-config.php` và điền thông tin kết nối DB (`DB_NAME = wp_shoptmdt`, `DB_USER = root`, `DB_PASSWORD = ''`).
4. **Truy cập & cấu hình**:
   * Mở `http://localhost/shoptmdt` (hoặc `/wp-admin` để đổi thông tin ngân hàng VietQR tại **WooCommerce → BQK TMĐT**).
   * *(Lưu ý: Database seed đã đặt lại tài khoản admin mẫu `quantrivien` — hãy reset mật khẩu qua phpMyAdmin/WP-CLI khi import mới).*

---

## Kiểm thử (Testing)

Kiểm tra cú pháp PHP và chạy bộ Unit Test (không cần cài thêm thư viện ngoài):

```bash
php tests/run.php
```

Phạm vi kiểm thử:
* Làm sạch và validate dữ liệu đầu vào trong `BQK_Settings::sanitize_settings()`.
* Logic giới hạn COD (`BQK_Checkout_Rules::is_cod_allowed()`).
* Logic lọc phương thức vận chuyển (`BQK_Checkout_Rules::apply_shipping_rules()`).
* Tạo & encode URL VietQR (`BQK_VietQR::build_qr_url()`).

---

**Tác giả:** Bùi Quang Khải — Đề tài Thương mại Điện tử (MSSV: 1923021073)
