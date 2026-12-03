<?php

/*
| Thông báo kiểm tra dữ liệu tiếng Việt cho các quy tắc MTMIoT đang dùng.
| Quy tắc nào không có ở đây sẽ lấy bản tiếng Anh (fallback_locale = en).
*/

return [
    'accepted' => ':Attribute phải được chấp nhận.',
    'alpha_dash' => ':Attribute chỉ gồm chữ, số, dấu gạch ngang và gạch dưới.',
    'enum' => ':Attribute đã chọn không hợp lệ.',
    'gt' => [
        'numeric' => ':Attribute phải lớn hơn :value.',
        'string' => ':Attribute phải dài hơn :value ký tự.',
        'file' => ':Attribute phải lớn hơn :value KB.',
        'array' => ':Attribute phải có nhiều hơn :value mục.',
    ],
    'array' => ':Attribute phải là một danh sách.',
    'boolean' => ':Attribute chỉ nhận đúng hoặc sai.',
    'confirmed' => 'Xác nhận :attribute không khớp.',
    'current_password' => 'Mật khẩu hiện tại không đúng.',
    'email' => ':Attribute phải là địa chỉ email hợp lệ.',
    'exists' => ':Attribute đã chọn không tồn tại.',
    'file' => ':Attribute phải là một tệp.',
    'image' => ':Attribute phải là hình ảnh.',
    'in' => ':Attribute đã chọn không hợp lệ.',
    'integer' => ':Attribute phải là số nguyên.',
    'lowercase' => ':Attribute phải viết thường.',
    'mimes' => ':Attribute phải là tệp có định dạng: :values.',
    'numeric' => ':Attribute phải là số.',
    'regex' => ':Attribute không đúng định dạng.',
    'required' => 'Vui lòng nhập :attribute.',
    'string' => ':Attribute phải là chuỗi ký tự.',
    'unique' => ':Attribute đã được sử dụng.',
    'url' => ':Attribute phải là đường dẫn hợp lệ.',

    'between' => [
        'array' => ':Attribute phải có từ :min đến :max mục.',
        'file' => ':Attribute phải từ :min đến :max KB.',
        'numeric' => ':Attribute phải từ :min đến :max.',
        'string' => ':Attribute phải dài từ :min đến :max ký tự.',
    ],
    'max' => [
        'array' => ':Attribute không được quá :max mục.',
        'file' => ':Attribute không được lớn hơn :max KB.',
        'numeric' => ':Attribute không được lớn hơn :max.',
        'string' => ':Attribute không được dài quá :max ký tự.',
    ],
    'min' => [
        'array' => ':Attribute phải có ít nhất :min mục.',
        'file' => ':Attribute phải có dung lượng ít nhất :min KB.',
        'numeric' => ':Attribute phải lớn hơn hoặc bằng :min.',
        'string' => ':Attribute phải có ít nhất :min ký tự.',
    ],
    'password' => [
        'letters' => ':Attribute phải chứa ít nhất một chữ cái.',
        'mixed' => ':Attribute phải có cả chữ hoa và chữ thường.',
        'numbers' => ':Attribute phải chứa ít nhất một chữ số.',
        'symbols' => ':Attribute phải chứa ít nhất một ký tự đặc biệt.',
        'uncompromised' => ':Attribute này đã từng bị lộ, vui lòng chọn :attribute khác.',
    ],

    'custom' => [],

    'attributes' => [
        'name' => 'họ tên',
        'email' => 'email',
        'password' => 'mật khẩu',
        'current_password' => 'mật khẩu hiện tại',
        'phone' => 'số điện thoại',
        'address' => 'địa chỉ',
        'recipient_name' => 'tên người nhận',
        'note' => 'ghi chú',
        'quantity' => 'số lượng',
        'q' => 'từ khóa',
    ],
];
