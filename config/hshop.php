<?php

/*
|--------------------------------------------------------------------------
| Nguồn dữ liệu mẫu: hshop.vn
|--------------------------------------------------------------------------
| Lệnh `php artisan hshop:scrape` đọc cấu hình này, gọi endpoint JSON công khai
| của từng collection trên hshop.vn (nền tảng Sapo) rồi lưu kết quả vào
| storage/app/scraped/hshop. Thư mục đó nằm ngoài Git vì repo để public.
|
| "sources": handle collection trên hshop => số sản phẩm cần lấy.
| "fallback": các collection dùng để bù khi nguồn chính không đủ hàng còn bán.
| "exclude": bỏ sản phẩm có tên chứa các từ khóa này (hshop đôi khi xếp nhầm danh mục).
| Tổng số lượng = 80 sản phẩm.
*/

return [

    'base_url' => 'https://hshop.vn',

    'user_agent' => 'MTMIoT-student-project/1.0 (do an mon hoc, chay local)',

    // Nghỉ giữa các request để không gây tải cho shop (mili giây).
    'delay_ms' => 1500,
    'image_delay_ms' => 400,

    // Số ảnh tối đa tải về cho mỗi sản phẩm.
    'max_images' => 3,

    // Số trang tối đa đọc trên mỗi collection khi chưa đủ sản phẩm.
    'max_pages' => 3,

    // Tồn kho thật của shop thường rất lớn; giới hạn lại cho dễ demo.
    'max_stock' => 150,

    'output_dir' => storage_path('app/scraped/hshop'),

    'categories' => [
        [
            'slug' => 'vi-dieu-khien',
            'name' => 'Vi điều khiển & Board phát triển',
            'description' => 'Arduino, ESP32, ESP8266 và các board phát triển cho dự án IoT.',
            'sources' => ['arduino-board' => 6, 'espressif' => 6],
            'fallback' => ['seeed-studio-xiao', 'stmicroelectronics-nucleo-board', 'arduino'],
        ],
        [
            'slug' => 'cam-bien',
            'name' => 'Cảm biến',
            'description' => 'Cảm biến nhiệt độ, độ ẩm, khoảng cách, chuyển động, ánh sáng, gia tốc.',
            'sources' => [
                'nhiet-do-do-am-mua' => 4,
                'khoang-cach-vat-can-radar' => 4,
                'chuyen-dong-rung' => 3,
                'anh-sang-am-thanh-mau-sac' => 3,
                'gia-toc-goc-nghieng-la-ban' => 2,
            ],
        ],
        [
            'slug' => 'module-truyen-thong',
            'name' => 'Module truyền thông',
            'description' => 'Module WiFi, Bluetooth, LoRa, RFID cho kết nối không dây.',
            'sources' => ['wifi' => 3, 'bluetooth' => 3, 'lora' => 3, 'rfid' => 3],
            'fallback' => ['4g-3g-2g-gsm-gprs', 'rf-thong-thuong', 'zigbee', 'mach-rf'],
            'exclude' => ['Màn hình', 'Power Profiler'],
        ],
        [
            'slug' => 'man-hinh',
            'name' => 'Màn hình',
            'description' => 'Màn hình LCD ký tự, LCD đồ họa và OLED.',
            'sources' => ['man-hinh-lcd-text' => 4, 'man-hinh-lcd-graphic' => 4],
        ],
        [
            'slug' => 'dong-co-relay',
            'name' => 'Động cơ & Relay',
            'description' => 'Mạch điều khiển động cơ, module relay đóng ngắt.',
            'sources' => ['mach-dieu-khien-dong-co' => 5, 'dong-ngat-relay' => 5],
        ],
        [
            'slug' => 'nguon-pin',
            'name' => 'Nguồn & Pin',
            'description' => 'Mạch giảm áp, tăng áp, sạc pin, adapter và pin.',
            'sources' => ['nguon-giam-ap-tang-ap-sac-pin' => 6, 'nguon-dien-pin-sac' => 4],
        ],
        [
            'slug' => 'phu-kien',
            'name' => 'Phụ kiện & Dụng cụ',
            'description' => 'Dây cắm, breadboard, đầu nối, dụng cụ hàn và phụ kiện Arduino.',
            'sources' => [
                'day-cam-breadboard-connector' => 6,
                'dung-cu-han-mach-in-soldering-pcb-tool' => 3,
                'phu-kien-arduino' => 3,
            ],
        ],
    ],

];
