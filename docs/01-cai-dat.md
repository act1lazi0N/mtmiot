# 1. Cài đặt

Hướng dẫn cài MTMIoT từ đầu trên một máy Windows mới. Toàn bộ lệnh gõ trong **PowerShell**.

## Cần chuẩn bị

| Phần mềm | Yêu cầu | Kiểm tra |
|---|---|---|
| PHP | **8.3 trở lên**, có các extension `pdo_mysql`, `mbstring`, `intl`, `gd`, `zip`, `fileinfo`, `openssl` | `php -v` |
| Composer | 2.x | `composer -V` |
| Node.js | 20 trở lên (đi kèm npm) | `node -v` |
| MySQL / MariaDB | Có sẵn trong XAMPP | Bật được MySQL trong XAMPP Control Panel |
| Git | Bất kỳ | `git --version` |

> **XAMPP bản cũ đi kèm PHP 8.2**, không chạy được Laravel 13. Xem mục [Nâng PHP trong XAMPP](#nâng-php-trong-xampp) bên dưới.

## Các bước cài

### Bước 1. Lấy mã nguồn

```powershell
git clone <địa chỉ repo GitHub> mtmshop
```
```powershell
cd mtmshop
```

### Bước 2. Cài thư viện

```powershell
composer install
```
```powershell
npm install
```

### Bước 3. Tạo file cấu hình

```powershell
Copy-Item .env.example .env
```
```powershell
php artisan key:generate
```

Mở file `.env` và kiểm tra phần database. Mặc định đã đúng với XAMPP (user `root`, không mật khẩu):

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=mtmiot
DB_USERNAME=root
DB_PASSWORD=
```

Nếu MySQL của bạn có mật khẩu thì điền vào `DB_PASSWORD`.

### Bước 4. Tạo database

Bật **MySQL** trong XAMPP Control Panel, rồi chạy lệnh dưới. Đổi `D:\Xampp` thành thư mục cài XAMPP trên máy bạn (thường là `C:\xampp`):

```powershell
D:\Xampp\mysql\bin\mysql -uroot -e "CREATE DATABASE mtmiot CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
```

Cũng có thể tạo bằng phpMyAdmin: tạo database tên `mtmiot`, bảng mã `utf8mb4_unicode_ci`.

### Bước 5. Tạo đường dẫn ảnh

```powershell
php artisan storage:link
```

Lệnh này tạo `public/storage` trỏ tới `storage/app/public` để trình duyệt đọc được ảnh sản phẩm.

### Bước 6. Lấy dữ liệu sản phẩm mẫu

Cần có Internet, mất khoảng 5 phút:

```powershell
php artisan hshop:scrape
```

Chi tiết xem [Dữ liệu mẫu](03-du-lieu-mau.md).

### Bước 7. Tạo bảng và nạp dữ liệu

```powershell
php artisan migrate --seed
```

Kết quả: 7 danh mục, 80 sản phẩm, khoảng 190 ảnh, 40 đơn mẫu, 1 tài khoản admin và 5 tài khoản khách.

### Bước 8. Build giao diện

```powershell
npm run build
```

Lần build đầu sẽ tải font chữ về máy nên cần mạng. Sau đó web chạy được khi không có Internet.

### Bước 9. Chạy thử

```powershell
php artisan serve
```

Mở http://localhost:8000 và đăng nhập bằng `admin@mtmiot.test` / `password`.

Cài đặt xong. Cách chạy hằng ngày xem [Chạy và phát triển](02-chay-va-phat-trien.md).

## Nâng PHP trong XAMPP

Làm khi `php -v` báo phiên bản dưới 8.3.

1. Tắt Apache và MySQL trong XAMPP Control Panel.
2. Tải bản **PHP 8.3, Thread Safe, x64** (file zip có chữ `vs16`) tại https://windows.php.net/download/.
3. Đổi tên thư mục `D:\Xampp\php` thành `D:\Xampp\php82-backup` để giữ bản cũ.
4. Giải nén file zip vào `D:\Xampp\php`.
5. Trong `D:\Xampp\php`, chép `php.ini-development` thành `php.ini`, rồi mở ra sửa:
   - Bỏ dấu `;` ở đầu các dòng `extension=curl`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `zip`, `sodium`.
   - Thêm cuối file:
     ```
     extension_dir="D:\Xampp\php\ext"
     date.timezone=Asia/Ho_Chi_Minh
     memory_limit=512M
     upload_max_filesize=40M
     post_max_size=40M
     ```
6. Mở PowerShell mới và chạy `php -v` để kiểm tra.

Muốn quay về bản cũ thì đổi tên hai thư mục ngược lại.
