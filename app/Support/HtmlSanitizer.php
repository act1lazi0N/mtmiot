<?php

namespace App\Support;

use Illuminate\Support\Str;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer as SymfonySanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Lọc HTML không tin cậy (mô tả lấy từ hshop, nội dung nhập bằng CKEditor)
 * trước khi lưu vào DB. Chỉ nội dung đã qua lớp này mới được render bằng {!! !!}.
 */
class HtmlSanitizer
{
    /** Các thẻ bị xóa cả thẻ lẫn nội dung bên trong. */
    private const DROPPED = [
        'img', 'picture', 'figure', 'video', 'audio', 'source', 'iframe',
        'object', 'embed', 'svg', 'math', 'form', 'input', 'button', 'select', 'textarea',
    ];

    public function clean(?string $html, bool $stripLinks = false): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $config = (new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowLinkSchemes(['https', 'http', 'mailto'])
            ->forceAttribute('a', 'rel', 'noopener noreferrer nofollow')
            // Mặc định Symfony chỉ nhận 20.000 byte rồi cắt bớt; mô tả sản phẩm có thể dài hơn.
            ->withMaxInputLength(200_000);

        foreach (self::DROPPED as $element) {
            $config = $config->dropElement($element);
        }

        if ($stripLinks) {
            // Bỏ thẻ <a> nhưng giữ lại chữ bên trong (ví dụ link chéo sang sản phẩm của hshop).
            $config = $config->blockElement('a');
        }

        $clean = (new SymfonySanitizer($config))->sanitize($html);

        // Dọn các đoạn rỗng chỉ chứa &nbsp; hoặc khoảng trắng.
        $clean = preg_replace('#<p>(\s|&nbsp;|\x{00A0})*</p>#u', '', $clean) ?? $clean;

        return trim($clean);
    }

    /** Rút gọn HTML thành đoạn văn bản ngắn cho phần mô tả tóm tắt. */
    public function excerpt(?string $html, int $limit = 200): string
    {
        $text = html_entity_decode(strip_tags($html ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');

        return Str::limit($text, $limit);
    }
}
