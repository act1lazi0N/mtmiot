# 3. Dữ liệu mẫu

Dữ liệu mẫu gồm hai phần, chạy bằng hai lệnh riêng:

| Lệnh | Làm gì | Cần Internet |
|---|---|---|
| `php artisan hshop:scrape` | Tải thông tin và ảnh sản phẩm về `storage/app/scraped/hshop` | Có |
| `php artisan db:seed` | Đọc file đã tải, nạp vào database, tạo tài khoản và đơn mẫu | Không |

Lệnh thứ nhất chỉ cần chạy một lần trên mỗi máy. Lệnh thứ hai chạy bao nhiêu lần cũng được.

## Lấy sản phẩm mẫu

```powershell
php artisan hshop:scrape
```

- Lấy 80 sản phẩm còn hàng, có ảnh, chia vào 7 danh mục. Mỗi sản phẩm tối đa 3 ảnh.
- Nghỉ khoảng 1,5 giây giữa các lần gọi để không làm phiền cửa hàng nguồn.
- Chạy lại thì bỏ qua ảnh đã tải.
- Chỉ lấy dữ liệu, không lấy ảnh:
  ```powershell
  php artisan hshop:scrape --no-images
  ```

### Đổi danh mục hoặc số lượng

Sửa [config/hshop.php](../config/hshop.php). Mỗi danh mục có:

| Khóa | Ý nghĩa |
|---|---|
| `slug`, `name`, `description` | Đường dẫn, tên và mô tả danh mục trên MTMIoT |
| `sources` | Collection bên nguồn và số sản phẩm lấy từ đó |
| `fallback` | Collection dự phòng, dùng khi nguồn chính không đủ hàng |
| `exclude` | Bỏ sản phẩm có tên chứa các từ này (nguồn đôi khi xếp nhầm danh mục) |

Sửa xong chạy lại `hshop:scrape` rồi `migrate:fresh --seed`.

## Nạp vào database

Nạp lần đầu (sau khi đã tạo bảng):

```powershell
php artisan db:seed
```

**Làm mới hoàn toàn**, nên chạy trước mỗi buổi demo:

```powershell
php artisan migrate:fresh --seed
```

> Lệnh này **xóa sạch** database rồi tạo lại: mọi đơn hàng, tài khoản và sản phẩm bạn tự thêm sẽ mất.

Dữ liệu sau khi nạp:

| Loại | Số lượng |
|---|---|
| Danh mục | 7 |
| Sản phẩm | 80, khoảng 190 ảnh |
| Đơn hàng mẫu | 40, rải trong 30 ngày qua, đủ 4 trạng thái |
| Tài khoản | 1 admin, 5 khách |

Đơn mẫu chỉ dùng để trang thống kê có số liệu, không làm thay đổi tồn kho. Nếu database đã có đơn thì bước tạo đơn mẫu sẽ tự bỏ qua.

## Tài khoản mẫu

| Email | Vai trò | Mật khẩu |
|---|---|---|
| `admin@mtmiot.test` | Quản trị viên | `password` |
| `khach@mtmiot.test` | Khách hàng | `password` |
| `an@`, `binh@`, `cuong@`, `duc@mtmiot.test` | Khách hàng có sẵn đơn | `password` |

Đổi mật khẩu admin và khách demo bằng cách thêm vào `.env` trước khi seed:

```
SEED_ADMIN_PASSWORD=matkhaumoi
SEED_CUSTOMER_PASSWORD=matkhaumoi
```

## Vì sao dữ liệu không có trong Git

Repo để public, còn ảnh và mô tả là của cửa hàng nguồn. Vì vậy thư mục `storage/app/scraped` nằm trong `.gitignore`. Đừng xóa dòng đó, và đừng commit thư mục `storage/app/public/products`.
