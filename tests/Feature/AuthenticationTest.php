<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_pages_render(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Đăng nhập');
        $this->get(route('register'))->assertOk()->assertSee('Tạo tài khoản');
    }

    public function test_new_user_is_registered_as_customer_even_if_role_is_submitted(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Nguyễn Văn A',
            'email' => 'a@example.com',
            'password' => 'matkhau123',
            'password_confirmation' => 'matkhau123',
            'role' => 'admin',
            'is_locked' => 0,
        ])->assertRedirect('/');

        $user = User::where('email', 'a@example.com')->firstOrFail();
        $this->assertSame(UserRole::Customer, $user->role);
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_log_in_with_correct_password(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_shows_vietnamese_error(): void
    {
        $user = User::factory()->create();

        $this->from(route('login'))
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'sai-mat-khau'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Email hoặc mật khẩu không đúng.']);

        $this->assertGuest();
    }

    public function test_locked_user_cannot_log_in(): void
    {
        $user = User::factory()->locked()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_locked_while_logged_in_is_logged_out_on_next_request(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $user->forceFill(['is_locked' => true])->save();

        $this->get(route('home'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
