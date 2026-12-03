<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Tài khoản mẫu CHỈ dùng khi chạy local.
     * Mật khẩu lấy từ SEED_ADMIN_PASSWORD / SEED_CUSTOMER_PASSWORD trong .env (mặc định "password").
     */
    public function run(): void
    {
        $this->seedUser('admin@mtmiot.test', 'Quản trị MTMIoT', UserRole::Admin, env('SEED_ADMIN_PASSWORD', 'password'));
        $this->seedUser('khach@mtmiot.test', 'Khách hàng Demo', UserRole::Customer, env('SEED_CUSTOMER_PASSWORD', 'password'));

        $this->call(CatalogSeeder::class);
        $this->call(DemoOrderSeeder::class);
    }

    private function seedUser(string $email, string $name, UserRole $role, string $password): void
    {
        $user = User::firstOrNew(['email' => $email]);
        $user->fill(['name' => $name, 'password' => $password]);
        // role/is_locked không fillable nên gán trực tiếp.
        $user->forceFill(['role' => $role, 'is_locked' => false, 'email_verified_at' => now()])->save();
    }
}
