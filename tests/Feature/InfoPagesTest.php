<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InfoPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_policy_pages_render(): void
    {
        $this->get(route('pages.guide'))->assertOk()->assertSee('Hướng dẫn mua hàng');
        $this->get(route('pages.shipping'))->assertOk()->assertSee('30.000₫')->assertSee('500.000₫');
        $this->get(route('pages.payment'))->assertOk()->assertSee('COD');
        $this->get(route('pages.returns'))->assertOk()->assertSee('Đổi trả trong 7 ngày');
    }

    public function test_footer_shows_contact_details_and_policy_links(): void
    {
        config(['shop.contact.hotline' => '0911 222 333', 'shop.contact.email' => 'test@shop.vn']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('0911 222 333')
            ->assertSee('test@shop.vn')
            ->assertSee(route('pages.returns'))
            ->assertDontSee('đồ án môn học');
    }
}
