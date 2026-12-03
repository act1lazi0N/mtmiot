# MTMIoT

Website bán linh kiện điện tử cho dự án IoT: vi điều khiển (Arduino, ESP32), cảm biến, module truyền thông, màn hình, động cơ, nguồn và phụ kiện. Khách đặt hàng và thanh toán khi nhận hàng (COD). Quản trị viên quản lý sản phẩm, đơn hàng, người dùng và xem thống kê doanh thu.

## Tính năng

**Khách hàng**
- Xem sản phẩm theo danh mục, tìm theo tên, mã SKU hoặc thương hiệu, sắp xếp theo giá, lọc hàng còn.
- Đăng ký, đăng nhập. Phải đăng nhập mới thêm được vào giỏ.
- Giỏ hàng lưu theo tài khoản, đặt hàng COD, theo dõi đơn và tự hủy đơn khi đơn còn "Chờ xử lý".

**Quản trị (`/admin`)**
- Thống kê: doanh thu tháng và tổng, biểu đồ 30 ngày, sản phẩm bán chạy, hàng sắp hết.
- Thêm, sửa, xóa danh mục và sản phẩm. Mô tả soạn bằng CKEditor, mỗi sản phẩm tối đa 8 ảnh.
- Quản lý đơn: Chờ xử lý → Đang giao → Hoàn tất, hoặc hủy (tự hoàn lại tồn kho).
- Khóa và mở khóa tài khoản khách.

## Công nghệ

| Thành phần | Phiên bản |
|---|---|
| PHP | 8.3 trở lên |
| Laravel | 13 (đăng nhập bằng Laravel Fortify) |
| Cơ sở dữ liệu | MySQL hoặc MariaDB (XAMPP) |
| Giao diện | Blade, Tailwind CSS 4, Vite |
| Soạn thảo | CKEditor 5 |
| Kiểm thử | PHPUnit |

## Chạy nhanh

Máy đã cài sẵn dự án thì chỉ cần:

1. Mở **XAMPP Control Panel**, bấm **Start** ở dòng **MySQL**.
2. Trong thư mục dự án, chạy:
   ```powershell
   php artisan serve
   ```
3. Mở http://localhost:8000

Cài trên máy mới: xem [Cài đặt](docs/01-cai-dat.md).

## Tài khoản mẫu

Mật khẩu của cả hai đều là `password`.

| Vai trò | Email |
|---|---|
| Quản trị viên | `admin@mtmiot.test` |
| Khách hàng | `khach@mtmiot.test` |

## Tài liệu

| Tài liệu | Nội dung |
|---|---|
| [1. Cài đặt](docs/01-cai-dat.md) | Cài từ đầu trên một máy mới |
| [2. Chạy và phát triển](docs/02-chay-va-phat-trien.md) | Chạy hằng ngày, sửa giao diện, chạy test, cấu hình |
| [3. Dữ liệu mẫu](docs/03-du-lieu-mau.md) | Lấy sản phẩm mẫu, nạp lại dữ liệu trước buổi demo |
| [4. Hướng dẫn khách hàng](docs/04-huong-dan-khach-hang.md) | Mua hàng từ lúc tạo tài khoản đến khi nhận đơn |
| [5. Hướng dẫn quản trị](docs/05-huong-dan-quan-tri.md) | Dùng trang `/admin` |
| [6. Xử lý lỗi](docs/06-xu-ly-loi.md) | Các lỗi hay gặp và cách sửa |

## Cấu trúc thư mục chính

```
app/
  Actions/Orders/        Đặt đơn, hủy đơn (trừ và hoàn tồn kho)
  Console/Commands/      Lệnh hshop:scrape lấy dữ liệu mẫu
  Enums/                 Vai trò người dùng, trạng thái đơn
  Http/Controllers/      Trang khách; Admin/ là trang quản trị
  Models/                Category, Product, Order, ...
  Support/               Giỏ hàng, bộ lọc HTML
config/shop.php          Phí ship, mức miễn phí ship, thông tin liên hệ
config/hshop.php         Danh mục và số lượng sản phẩm mẫu
database/                Migration, factory, seeder
resources/views/         Giao diện Blade
tests/                   Test PHPUnit
```

## Lưu ý về dữ liệu mẫu

Sản phẩm và ảnh mẫu được lấy từ một cửa hàng linh kiện có thật, chỉ để chạy thử trên máy. Thư mục `storage/app/scraped` đã được loại khỏi Git nên dữ liệu này không có trong repo. Máy mới cần chạy `php artisan hshop:scrape` để tải lại (xem [Dữ liệu mẫu](docs/03-du-lieu-mau.md)).
