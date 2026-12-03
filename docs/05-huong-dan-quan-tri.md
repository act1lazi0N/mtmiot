# 5. Hướng dẫn quản trị

Trang quản trị ở http://localhost:8000/admin. Chỉ tài khoản có vai trò **Quản trị viên** vào được; tài khoản khách sẽ gặp lỗi 403.

Đăng nhập bằng `admin@mtmiot.test` / `password`, rồi bấm vào tên ở góc phải header và chọn **Trang quản trị**. Menu bên trái có 5 mục: Thống kê, Đơn hàng, Sản phẩm, Danh mục, Người dùng. Mục **← Về cửa hàng** đưa bạn về trang bán hàng.

## Thống kê

Trang đầu tiên khi vào `/admin`.

| Khối | Nội dung |
|---|---|
| Doanh thu tháng này, Tổng doanh thu | Chỉ tính đơn **Hoàn tất** |
| Khách hàng | Số tài khoản khách |
| Sản phẩm sắp hết | Sản phẩm đang bán còn từ 5 cái trở xuống |
| Đơn hàng theo trạng thái | Số đơn ở mỗi trạng thái |
| Doanh thu 30 ngày qua | Biểu đồ cột theo ngày. Rê chuột lên cột để xem số tiền, hoặc mở **Xem số liệu theo ngày** |
| Bán chạy nhất | 5 sản phẩm bán nhiều nhất trong các đơn hoàn tất |
| Đơn mới nhất | 5 đơn gần đây, bấm mã đơn để xử lý |
| Sắp hết hàng | Danh sách sản phẩm cần nhập thêm, bấm tên để sửa tồn kho |

## Đơn hàng

### Tìm đơn

- Bấm các ô **Tất cả, Chờ xử lý, Đang giao, Hoàn tất, Đã hủy** phía trên để lọc nhanh.
- Ô **Tìm kiếm** nhận mã đơn, số điện thoại hoặc tên người nhận. Bấm **Lọc** để tìm.

### Xử lý đơn

Bấm mã đơn để mở chi tiết. Khung **Xử lý đơn** chỉ hiện các bước được phép:

```
Chờ xử lý ──► Đang giao ──► Hoàn tất
    │             │
    └──► Đã hủy ◄─┘
```

| Đơn đang ở | Nút có thể bấm |
|---|---|
| Chờ xử lý | **Chuyển sang Đang giao**, **Hủy đơn** |
| Đang giao | **Hoàn tất**, **Hủy đơn** |
| Hoàn tất / Đã hủy | Không còn nút: "Đơn đã đóng, không đổi trạng thái được nữa." |

- **Hủy đơn** sẽ hỏi xác nhận và **tự cộng lại tồn kho** cho các sản phẩm trong đơn.
- Đơn **Hoàn tất** mới được tính vào doanh thu.
- Tên và giá trong đơn là giá lúc khách đặt. Sau này bạn đổi giá hay xóa sản phẩm thì đơn cũ vẫn giữ nguyên.

## Sản phẩm

### Danh sách

- Tìm theo tên hoặc SKU, lọc theo **Danh mục** và **Trạng thái** (đang bán, đang ẩn, hết hàng), bấm **Lọc**. **Xóa lọc** để xem lại tất cả.
- Cột **Tồn kho** tô đỏ khi đã hết hàng.

### Thêm sản phẩm

1. Bấm **Thêm sản phẩm**.
2. Điền các ô:

| Ô | Ghi chú |
|---|---|
| Tên sản phẩm | Bắt buộc |
| Đường dẫn | Để trống thì tự tạo từ tên (ví dụ `module-relay-5v`) |
| Mã SKU | Không bắt buộc, không được trùng sản phẩm khác |
| Mô tả ngắn | Để trống thì tự lấy đoạn đầu của mô tả chi tiết |
| Mô tả chi tiết | Soạn bằng trình soạn thảo: tiêu đề, in đậm, danh sách, bảng thông số, link |
| Danh mục | Bắt buộc |
| Thương hiệu | Không bắt buộc |
| Giá bán (₫) | Số nguyên, ví dụ `125000` |
| Giá gốc (₫) | Chỉ điền khi đang giảm giá, phải lớn hơn giá bán. Web tự hiện nhãn -xx% |
| Tồn kho | Số lượng đang có |
| Hiện trên cửa hàng | Bỏ tick để ẩn sản phẩm khỏi trang bán hàng mà không xóa |
| Ảnh sản phẩm | JPG, PNG hoặc WEBP, mỗi ảnh tối đa 2 MB, tối đa 8 ảnh mỗi sản phẩm. Chọn nhiều ảnh một lúc được |

3. Bấm **Lưu**.

> Mô tả được lọc trước khi lưu: mã JavaScript, thuộc tính `style` và ảnh chèn trong mô tả sẽ bị bỏ. Ảnh sản phẩm hãy tải lên ở ô **Ảnh sản phẩm**.

### Sửa sản phẩm

Bấm **Sửa** ở dòng sản phẩm.

- Ảnh đầu tiên có nhãn **Ảnh chính**, dùng làm ảnh đại diện.
- Bấm dấu **×** trên ảnh để xóa ảnh đó. Thao tác này gửi ngay, nên hãy **Lưu** các thay đổi khác trước khi xóa ảnh.
- Ảnh mới tải lên được xếp sau các ảnh cũ.

### Xóa sản phẩm

Bấm **Xóa** ở danh sách. Sản phẩm biến mất khỏi cửa hàng nhưng vẫn được giữ lại trong các đơn hàng cũ. Muốn tạm ngừng bán thì nên bỏ tick **Hiện trên cửa hàng** thay vì xóa.

## Danh mục

- **Thêm danh mục:** nhập tên. Đường dẫn để trống thì tự tạo. **Thứ tự** càng nhỏ càng đứng trước trên menu.
- **Sửa** để đổi tên, mô tả, thứ tự.
- **Xóa:** chỉ xóa được danh mục **không còn sản phẩm nào**, kể cả sản phẩm đã xóa. Hãy chuyển sản phẩm sang danh mục khác trước.

## Người dùng

- Tìm theo tên, email, số điện thoại. Lọc theo **Vai trò** và **Trạng thái**.
- Bấm **Khóa** để khóa tài khoản khách. Người đó bị đăng xuất ngay và không đăng nhập lại được.
- Bấm **Mở khóa** để cho dùng lại.
- Không khóa được chính mình hay quản trị viên khác.

## Kịch bản demo gợi ý

1. Chạy `php artisan migrate:fresh --seed` để có dữ liệu sạch.
2. Đăng nhập `khach@mtmiot.test`, tìm "ESP32", thêm 2 sản phẩm vào giỏ, đặt hàng.
3. Đăng xuất, đăng nhập `admin@mtmiot.test`. Mở **Đơn hàng**, đơn vừa đặt đang **Chờ xử lý**.
4. Chuyển đơn sang **Đang giao** rồi **Hoàn tất**. Mở **Thống kê** để thấy doanh thu tăng.
5. Vào **Sản phẩm**, sửa giá một sản phẩm, thêm giá gốc để hiện nhãn giảm giá trên cửa hàng.
6. Vào **Người dùng**, khóa một khách rồi thử đăng nhập bằng tài khoản đó để thấy bị chặn.
