# 6. Xử lý lỗi

## Lỗi khi chạy web

| Thấy lỗi | Nguyên nhân | Cách sửa |
|---|---|---|
| `SQLSTATE[HY000] [2002]` hoặc `No connection could be made` | MySQL chưa bật | Bấm **Start** MySQL trong XAMPP Control Panel |
| `SQLSTATE[HY000] [1049] Unknown database 'mtmiot'` | Chưa tạo database | Làm [Bước 4 phần Cài đặt](01-cai-dat.md#bước-4-tạo-database) |
| `SQLSTATE[42S02] Base table or view not found` | Chưa tạo bảng | `php artisan migrate --seed` |
| `Vite manifest not found` | Chưa build giao diện | `npm run build` |
| Trang mất hết CSS | Còn sót file `public\hot` sau khi tắt `npm run dev` | Xóa `public\hot`, chạy `npm run build` |
| Thêm class Tailwind mới nhưng không thấy tác dụng | Chưa build lại | `npm run build` hoặc để `npm run dev` chạy |
| Ảnh sản phẩm không hiện | Thiếu đường dẫn `public/storage` | `php artisan storage:link` |
| Trang chủ trống, không có sản phẩm | Chưa có dữ liệu mẫu | `php artisan hshop:scrape` rồi `php artisan migrate:fresh --seed` |
| `No application encryption key has been specified` | Thiếu `APP_KEY` trong `.env` | `php artisan key:generate` |
| `Failed to listen on 127.0.0.1:8000` | Cổng 8000 đang bị chương trình khác dùng | `php artisan serve --port=8001` |
| `419 Page Expired` khi gửi form | Phiên đăng nhập hết hạn hoặc vừa chạy `migrate:fresh` | Tải lại trang rồi gửi lại |
| `403` khi vào `/admin` | Tài khoản không phải quản trị viên | Đăng nhập `admin@mtmiot.test` |
| Sửa `.env` mà không có tác dụng | Server còn giữ cấu hình cũ | `php artisan optimize:clear`, rồi chạy lại `php artisan serve` |

## Lỗi khi cài đặt

| Thấy lỗi | Nguyên nhân | Cách sửa |
|---|---|---|
| `composer install` báo cần `php >=8.3` | PHP quá cũ | [Nâng PHP trong XAMPP](01-cai-dat.md#nâng-php-trong-xampp) |
| `the requested PHP extension intl/zip/gd is missing` | Extension chưa bật trong `php.ini` | Bỏ dấu `;` trước dòng `extension=...` tương ứng trong `php.ini` |
| `php` hoặc `composer` "is not recognized" | Chưa có trong PATH | Thêm thư mục PHP (ví dụ `D:\Xampp\php`) vào biến môi trường Path, mở PowerShell mới |
| `npm install` báo lỗi mạng | Mạng chặn registry npm | Thử mạng khác, hoặc chạy lại lệnh |
| `npm run build` treo ở bước fonts | Đang tải font lần đầu | Chờ, cần có Internet ở lần build đầu |
| `hshop:scrape` báo "Không đọc được ..." | Mất mạng hoặc cửa hàng nguồn đổi đường dẫn | Chạy lại. Vẫn lỗi thì đổi handle trong [config/hshop.php](../config/hshop.php) |

## Xem log lỗi

Lỗi chi tiết được ghi trong `storage/logs/laravel.log`. Xem 50 dòng cuối:

```powershell
Get-Content storage\logs\laravel.log -Tail 50
```

## Làm lại từ đầu

Khi dữ liệu bị rối và không cần giữ gì:

```powershell
php artisan optimize:clear
```
```powershell
php artisan migrate:fresh --seed
```
```powershell
npm run build
```
