<?php

namespace Tests\Unit;

use App\Support\HtmlSanitizer;
use PHPUnit\Framework\TestCase;

class HtmlSanitizerTest extends TestCase
{
    private HtmlSanitizer $sanitizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sanitizer = new HtmlSanitizer;
    }

    public function test_it_removes_scripts_event_handlers_and_inline_styles(): void
    {
        $html = '<p style="color:red" onclick="alert(1)">Xin chào</p><script>alert(1)</script>';

        $this->assertSame('<p>Xin chào</p>', $this->sanitizer->clean($html));
    }

    public function test_it_drops_images_and_iframes(): void
    {
        $html = '<p>A</p><img src="https://evil.test/x.jpg" onerror="alert(1)"><iframe src="https://evil.test"></iframe>';

        $this->assertSame('<p>A</p>', $this->sanitizer->clean($html));
    }

    public function test_it_blocks_javascript_links(): void
    {
        $clean = $this->sanitizer->clean('<a href="javascript:alert(1)">bấm</a>');

        $this->assertStringNotContainsString('javascript:', $clean);
    }

    public function test_it_can_strip_links_but_keep_their_text(): void
    {
        $clean = $this->sanitizer->clean('<p>Mua thêm <a href="https://hshop.vn/cap">cáp USB</a></p>', stripLinks: true);

        $this->assertSame('<p>Mua thêm cáp USB</p>', $clean);
    }

    public function test_it_keeps_long_descriptions_intact(): void
    {
        // ~60 KB, vượt giới hạn 20 KB mặc định của Symfony.
        $html = '<p>'.str_repeat('Thông số kỹ thuật. ', 3000).'</p>';

        $this->assertSame($html, $this->sanitizer->clean($html));
    }

    public function test_excerpt_returns_plain_text(): void
    {
        $this->assertSame('ESP32 có WiFi và Bluetooth', $this->sanitizer->excerpt('<p>ESP32 <b>có</b> WiFi&nbsp;và Bluetooth</p>'));
    }
}
