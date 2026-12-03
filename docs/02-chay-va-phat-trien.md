# 2. Chạy và phát triển

## Chạy hằng ngày

1. Mở **XAMPP Control Panel**, bấm **Start** ở dòng **MySQL**. Không cần bật Apache.
2. Mở PowerShell ở thư mục dự án:
   ```powershell
   cd "F:\Process in University\Project\mtmshop"
   ```
3. Chạy server:
   ```powershell
   php artisan serve
   ```
4. Mở http://localhost:8000

Tắt: bấm `Ctrl + C` trong cửa sổ PowerShell, rồi bấm **Stop** MySQL trong XAMPP.

## Các địa chỉ chính

| Trang | Địa chỉ |
|---|---|
| Trang chủ | http://localhost:8000 |
| Tất cả sản phẩm | http://localhost:8000/san-pham |
| Giỏ hàng | http://localhost:8000/gio-hang |
| Đơn hàng của tôi | http://localhost:8000/don-hang |
| Quản trị | http://localhost:8000/admin |

## Khi sửa code

| Sửa gì | Làm gì |
|---|---|
| File PHP, Blade (`resources/views`) | Tải lại trang là thấy |
| CSS, JS, thêm class Tailwind mới | Chạy `npm run dev` ở một cửa sổ PowerShell thứ hai |
| Thêm migration mới | Chạy `php artisan migrate` |

`npm run dev` tự build lại mỗi khi lưu file. Sửa xong thì tắt bằng `Ctrl + C` và build bản cuối:

```powershell
npm run build
```

> Nếu tắt `npm run dev` đột ngột mà trang mất CSS, xóa file `public\hot` rồi chạy `npm run build`.

## Chạy test

Chạy toàn bộ (95 test):

```powershell
php artisan test
```

Chạy một file:

```powershell
php artisan test tests/Feature/CheckoutTest.php
```

Test dùng SQLite trong bộ nhớ nên **không đụng tới dữ liệu MySQL** của bạn.

Sau khi sửa file PHP, chạy công cụ định dạng code:

```powershell
vendor/bin/pint --dirty
```

## Cấu hình cửa hàng

### Phí giao hàng

Sửa trong [config/shop.php](../config/shop.php):

| Khóa | Mặc định | Ý nghĩa |
|---|---|---|
| `shipping_fee` | 30.000₫ | Phí giao mỗi đơn |
| `free_shipping_from` | 500.000₫ | Tạm tính từ mức này thì miễn phí giao |
| `max_quantity_per_item` | 99 | Số lượng tối đa của một sản phẩm trong giỏ |

### Thông tin liên hệ ở footer

Sửa trong file `.env`:

```
SHOP_HOTLINE="0900 000 000"
SHOP_EMAIL=hotro@mtmiot.vn
SHOP_ADDRESS="TP. Hồ Chí Minh"
SHOP_HOURS="Thứ 2 – Thứ 7, 8:00 – 17:30"
```

Sau khi sửa `.env`, tắt và chạy lại `php artisan serve`.

### Trang chính sách

Nội dung bốn trang hướng dẫn mua hàng, giao hàng, thanh toán, đổi trả nằm trong [resources/views/pages](../resources/views/pages). Sửa thẳng file `.blade.php` tương ứng.

### Màu và font

Khai báo ở đầu [resources/css/app.css](../resources/css/app.css), trong khối `@theme`. Đổi `--color-brand-*` là đổi màu chính toàn site. Sửa xong chạy `npm run build`.

## Các lệnh hay dùng

| Lệnh | Tác dụng |
|---|---|
| `php artisan serve` | Chạy web ở cổng 8000 |
| `php artisan serve --port=8001` | Chạy ở cổng khác |
| `php artisan migrate:fresh --seed` | Xóa sạch database và nạp lại dữ liệu mẫu |
| `php artisan route:list --except-vendor` | Xem danh sách đường dẫn |
| `php artisan optimize:clear` | Xóa cache cấu hình, route, view |
| `npm run build` | Build CSS/JS cho bản chạy thật |
| `php artisan test` | Chạy test |
