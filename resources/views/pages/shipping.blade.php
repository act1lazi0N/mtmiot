<x-info-page title="Giao hàng và phí ship">
    <ul>
        <li>Phí giao hàng: <x-price :value="config('shop.shipping_fee')" /> mỗi đơn.</li>
        <li>Miễn phí giao hàng cho đơn có tạm tính từ <x-price :value="config('shop.free_shipping_from')" />.</li>
        <li>Nội thành: 1–2 ngày làm việc. Tỉnh khác: 2–5 ngày làm việc.</li>
        <li>Đơn đặt trước 15:00 được xử lý trong ngày.</li>
    </ul>
    <p>Khi đơn chuyển sang "Đang giao", nhân viên giao hàng sẽ gọi trước khi đến. Bạn kiểm tra hàng rồi mới thanh toán.</p>
</x-info-page>
