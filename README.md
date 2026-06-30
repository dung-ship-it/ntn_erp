# NTN ERP – Hệ thống quản lý sản xuất

Hệ thống ERP toàn diện cho các nhà máy gia công và sản xuất vừa và nhỏ.

## Tính năng

| Module | Chức năng |
|---|---|
| **Nguyên vật liệu** | Danh mục NVL, nhập kho, theo dõi tồn kho tự động |
| **Sản phẩm** | Danh mục thành phẩm, xuất kho, tồn kho tự động |
| **Gia công** | Lệnh gia công, theo dõi tiến độ, thanh bar % hoàn thành |
| **Khách hàng** | Quản lý danh sách khách hàng |
| **Nhà cung cấp** | Quản lý danh sách nhà cung cấp |
| **Giao hàng** | Phiếu giao hàng, theo dõi trạng thái giao |
| **Hoá đơn** | Tạo hoá đơn, quản lý công nợ, trạng thái thanh toán |
| **Nhân viên** | Hồ sơ nhân sự, chức vụ, lương cơ bản |
| **Chấm công** | Chấm công theo ngày, tổng hợp tháng, loại ngày |
| **Bảng lương** | Tự động tính lương từ chấm công, phụ cấp, thưởng, khấu trừ |
| **Dashboard** | Tổng quan: đơn hàng, sản xuất, công nợ, nhân sự |

## Tech Stack

- **Backend:** PHP 7.4+ (vanilla, không framework)
- **Database:** MySQL 5.7+ (PDO với prepared statements)
- **Frontend:** Bootstrap 5.3, Font Awesome 6.4
- **Auth:** PHP native sessions

## Cài đặt

### Yêu cầu
- PHP 7.4 trở lên (khuyến nghị PHP 8.1+)
- MySQL 5.7 hoặc MariaDB 10.3+
- Web server: Apache (với `mod_rewrite`) hoặc Nginx

### Các bước cài đặt

**1. Clone dự án về máy chủ web:**
```bash
git clone <repo-url> /var/www/html/ntn_erp
```

**2. Tạo database và import schema:**
```bash
mysql -u root -p < database/schema.sql
```
Hoặc chạy nội dung file `database/schema.sql` trong phpMyAdmin.

**3. Cấu hình kết nối database:**

Chỉnh sửa file `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'ntn_erp');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
```

Hoặc dùng biến môi trường:
```bash
export DB_HOST=localhost
export DB_NAME=ntn_erp
export DB_USER=root
export DB_PASS=secret
```

**4. Cấu hình Web Server:**

*Apache – thêm vào `.htaccess` tại thư mục gốc:*
```apache
Options -Indexes
DirectoryIndex index.php
```

*Nginx:*
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
location ~ \.php$ {
    fastcgi_pass unix:/run/php/php8.1-fpm.sock;
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
}
```

**5. Truy cập hệ thống:**

Mở trình duyệt: `http://your-server/ntn_erp`

Tài khoản mặc định:
- **Username:** `admin`
- **Password:** `password`

> ⚠️ **Đổi mật khẩu ngay sau lần đăng nhập đầu tiên!**

## Cấu trúc thư mục

```
ntn_erp/
├── index.php               # Điểm vào chính
├── login.php               # Trang đăng nhập
├── logout.php              # Đăng xuất
├── config/
│   ├── database.php        # Kết nối PDO
│   └── auth.php            # Xác thực session
├── includes/
│   ├── header.php          # Layout header + sidebar
│   ├── footer.php          # Layout footer
│   └── helpers.php         # Hàm tiện ích dùng chung
├── modules/
│   ├── dashboard.php       # Dashboard tổng quan
│   ├── nvl/                # Nguyên vật liệu
│   ├── thanh_pham/         # Sản phẩm & xuất kho
│   ├── gia_cong/           # Lệnh gia công & tiến độ
│   ├── khach_hang/         # Khách hàng
│   ├── nha_cung_cap/       # Nhà cung cấp
│   ├── giao_hang/          # Giao hàng
│   ├── hoa_don/            # Hoá đơn
│   ├── nhan_su/            # Nhân viên
│   ├── cham_cong/          # Chấm công
│   └── luong/              # Bảng lương
├── api/                    # REST API (JSON)
│   ├── nvl.php
│   ├── san_pham.php
│   ├── khach_hang.php
│   ├── nha_cung_cap.php
│   ├── don_hang.php
│   ├── nhan_su.php
│   └── dashboard.php
└── database/
    └── schema.sql          # Schema MySQL đầy đủ
```

## Bảo mật

- Tất cả query dùng PDO prepared statements (chống SQL injection)
- Output được escape bằng `htmlspecialchars` (chống XSS)
- Session regenerate sau khi đăng nhập
- Kiểm tra xác thực trên mọi trang
- Mật khẩu hash bằng `password_hash()` (bcrypt)

## Đóng góp

Mọi đóng góp đều được chào đón. Vui lòng tạo Issue hoặc Pull Request.

## Giấy phép

MIT License