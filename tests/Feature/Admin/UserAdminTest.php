<?php

namespace Tests\Feature\Admin;

use App\Actions\Orders\PlaceOrder;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->admin()->create(['name' => 'Quản Trị']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $customer = User::factory()->create();

        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
        $this->patch(route('admin.users.lock', $customer))->assertRedirect(route('login'));
    }

    public function test_customer_gets_403(): void
    {
        $customer = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($customer)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($customer)->patch(route('admin.users.lock', $other))->assertForbidden();
        $this->assertFalse($other->fresh()->is_locked);
    }

    public function test_admin_sees_user_list_with_order_count(): void
    {
        $customer = User::factory()->create(['name' => 'Nguyễn Văn An']);
        $customer->cartItems()->create(['product_id' => Product::factory()->create()->id, 'quantity' => 1]);
        app(PlaceOrder::class)->handle($customer, [
            'recipient_name' => $customer->name,
            'phone' => '0912345678',
            'address' => '12 Nguyễn Trãi, Hà Nội',
        ]);

        $this->actingAs($this->admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Nguyễn Văn An')
            ->assertSee($customer->email)
            ->assertSee('0912345678')
            ->assertSee('Khách hàng')
            ->assertSee('Quản trị viên')
            ->assertViewHas('users', fn ($users): bool => $users->firstWhere('id', $customer->id)->orders_count === 1);
    }

    public function test_admin_can_search_by_name_email_and_phone(): void
    {
        User::factory()->create(['name' => 'Trần Thị Bình', 'email' => 'binh@example.com', 'phone' => '0922222222']);
        User::factory()->create(['name' => 'Lê Văn Cường', 'email' => 'cuong@example.com', 'phone' => '0933333333']);

        $this->actingAs($this->admin);

        $this->get(route('admin.users.index', ['q' => 'Bình']))
            ->assertSee('Trần Thị Bình')->assertDontSee('Lê Văn Cường');
        $this->get(route('admin.users.index', ['q' => 'cuong@']))
            ->assertSee('Lê Văn Cường')->assertDontSee('Trần Thị Bình');
        $this->get(route('admin.users.index', ['q' => '0922']))
            ->assertSee('Trần Thị Bình')->assertDontSee('Lê Văn Cường');
    }

    public function test_admin_can_filter_by_role_and_lock_state(): void
    {
        User::factory()->create(['name' => 'Khách Đang Dùng']);
        User::factory()->locked()->create(['name' => 'Khách Bị Khóa']);

        $this->actingAs($this->admin);

        $this->get(route('admin.users.index', ['role' => 'admin']))
            ->assertSee('Quản Trị')->assertDontSee('Khách Đang Dùng')->assertDontSee('Khách Bị Khóa');
        $this->get(route('admin.users.index', ['role' => 'customer', 'state' => 'locked']))
            ->assertSee('Khách Bị Khóa')->assertDontSee('Khách Đang Dùng');
        $this->get(route('admin.users.index', ['state' => 'active']))
            ->assertSee('Khách Đang Dùng')->assertDontSee('Khách Bị Khóa');

        // Giá trị lạ trên URL bị bỏ qua thay vì gây lỗi.
        $this->get(route('admin.users.index', ['role' => 'hacker', 'state' => ['x'], 'q' => ['y']]))
            ->assertOk()->assertSee('Khách Đang Dùng')->assertSee('Khách Bị Khóa');
    }

    public function test_admin_can_lock_and_unlock_customer(): void
    {
        $customer = User::factory()->create(['name' => 'Phạm Dũng']);
        DB::table('sessions')->insert([
            'id' => 'phien-cua-khach',
            'user_id' => $customer->id,
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);
        $oldToken = $customer->remember_token;

        $this->actingAs($this->admin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.lock', $customer))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status', 'Đã khóa tài khoản Phạm Dũng.');

        $customer->refresh();
        $this->assertTrue($customer->is_locked);
        $this->assertNotSame($oldToken, $customer->remember_token);
        $this->assertDatabaseMissing('sessions', ['user_id' => $customer->id]);

        $this->from(route('admin.users.index'))
            ->patch(route('admin.users.lock', $customer))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status', 'Đã mở khóa tài khoản Phạm Dũng.');

        $this->assertFalse($customer->fresh()->is_locked);
    }

    public function test_locked_customer_cannot_log_in(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($this->admin)->patch(route('admin.users.lock', $customer));
        $this->post(route('logout'));
        $this->assertGuest();

        $this->post(route('login.store'), ['email' => $customer->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_cannot_lock_self(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.lock', $this->admin))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrors('admin');

        $this->assertFalse($this->admin->fresh()->is_locked);
    }

    public function test_admin_cannot_lock_another_admin(): void
    {
        $otherAdmin = User::factory()->admin()->create();

        $this->actingAs($this->admin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.lock', $otherAdmin))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrors('admin');

        $this->assertFalse($otherAdmin->fresh()->is_locked);
    }

    public function test_lock_button_is_hidden_for_self_and_other_admins(): void
    {
        $otherAdmin = User::factory()->admin()->create();
        $customer = User::factory()->create();

        $this->actingAs($this->admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee(route('admin.users.lock', $customer))
            ->assertDontSee(route('admin.users.lock', $this->admin))
            ->assertDontSee(route('admin.users.lock', $otherAdmin));
    }
}
