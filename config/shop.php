<?php

return [

    // Phí giao hàng cố định (VND).
    'shipping_fee' => 30_000,

    // Đơn có tạm tính từ mức này trở lên được miễn phí giao hàng (VND).
    'free_shipping_from' => 500_000,

    // Số lượng tối đa của một sản phẩm trong một đơn.
    'max_quantity_per_item' => 99,

    // Thông tin liên hệ hiện ở footer và trang chính sách. Đổi trong .env.
    'contact' => [
        'hotline' => env('SHOP_HOTLINE', '0900 000 000'),
        'email' => env('SHOP_EMAIL', 'hotro@mtmiot.vn'),
        'address' => env('SHOP_ADDRESS', 'TP. Hồ Chí Minh'),
        'hours' => env('SHOP_HOURS', 'Thứ 2 – Thứ 7, 8:00 – 17:30'),
    ],

];
