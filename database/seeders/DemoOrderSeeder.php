<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Cart;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Lịch sử đơn hàng mẫu trong 30 ngày qua để trang thống kê có số liệu khi demo.
 * Chỉ là dữ liệu lịch sử nên KHÔNG trừ tồn kho. Đã có đơn thì bỏ qua.
 */
class DemoOrderSeeder extends Seeder
{
    private const ORDER_COUNT = 40;

    /** Bỏ I/O/0/1 giống mã đơn thật. */
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /** @var list<array{name: string, email: string, phone: string, address: string}> */
    private const CUSTOMERS = [
        ['name' => 'Nguyễn Văn An', 'email' => 'an@mtmiot.test', 'phone' => '0912345601', 'address' => '25 Lê Lợi, Quận 1, TP. Hồ Chí Minh'],
        ['name' => 'Trần Thị Bình', 'email' => 'binh@mtmiot.test', 'phone' => '0987654302', 'address' => '108 Trần Phú, Hà Đông, Hà Nội'],
        ['name' => 'Lê Hoàng Cường', 'email' => 'cuong@mtmiot.test', 'phone' => '0903456703', 'address' => '42 Nguyễn Văn Linh, Hải Châu, Đà Nẵng'],
        ['name' => 'Phạm Minh Đức', 'email' => 'duc@mtmiot.test', 'phone' => '0938765404', 'address' => '7 Đường 3/2, Ninh Kiều, Cần Thơ'],
    ];

    /** Tỉ lệ trạng thái: 60% hoàn tất, 15% đang giao, 15% chờ xử lý, 10% đã hủy. */
    private const STATUS_SHARE = ['completed' => 24, 'shipping' => 6, 'pending' => 6, 'cancelled' => 4];

    /** @var array<string, true> */
    private array $usedCodes = [];

    public function run(): void
    {
        if (Order::query()->exists()) {
            $this->command?->warn('Đã có đơn hàng, bỏ qua DemoOrderSeeder.');

            return;
        }

        $products = Product::query()->active()->where('price', '>', 0)->orderBy('id')->get(['id', 'name', 'sku', 'price']);

        if ($products->isEmpty()) {
            $this->command?->warn('Chưa có sản phẩm đang bán, bỏ qua DemoOrderSeeder. Hãy seed danh mục trước.');

            return;
        }

        // Cố định seed để chạy lại cho ra cùng dữ liệu.
        mt_srand(2026);

        DB::transaction(function () use ($products) {
            $customers = $this->customers();

            foreach ($this->schedule() as [$createdAt, $status]) {
                $this->createOrder($customers[mt_rand(0, count($customers) - 1)], $products, $createdAt, $status);
            }
        });

        mt_srand();
    }

    /**
     * Khách demo có sẵn (nếu có) cùng 4 khách mới.
     *
     * @return list<User>
     */
    private function customers(): array
    {
        $customers = [];

        $demo = User::query()->where('email', 'khach@mtmiot.test')->first();
        if ($demo) {
            $customers[] = $demo;
        }

        foreach (self::CUSTOMERS as $data) {
            $user = User::query()->firstOrNew(['email' => $data['email']]);

            if (! $user->exists) {
                $user->fill([...$data, 'password' => 'password']);
                $user->forceFill(['role' => UserRole::Customer, 'is_locked' => false, 'email_verified_at' => now()])->save();
            }

            $customers[] = $user;
        }

        return $customers;
    }

    /**
     * Thời điểm và trạng thái của từng đơn, sắp theo thời gian tăng dần.
     * Đơn gần đây nhất là chờ xử lý / đang giao, đơn cũ hơn là hoàn tất hoặc đã hủy.
     *
     * @return list<array{0: Carbon, 1: OrderStatus}>
     */
    private function schedule(): array
    {
        $dates = [];
        for ($i = 0; $i < self::ORDER_COUNT; $i++) {
            $date = today()->subDays(mt_rand(0, 29))->setTime(mt_rand(8, 22), mt_rand(0, 59), mt_rand(0, 59));
            $dates[] = $date->isFuture() ? now()->subMinutes(mt_rand(5, 120)) : $date;
        }
        usort($dates, fn (Carbon $a, Carbon $b) => $a->getTimestamp() <=> $b->getTimestamp());

        $old = array_merge(
            array_fill(0, self::STATUS_SHARE['completed'], OrderStatus::Completed),
            array_fill(0, self::STATUS_SHARE['cancelled'], OrderStatus::Cancelled),
        );
        // Xáo trộn bằng mt_rand để giữ tính lặp lại được.
        for ($i = count($old) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$old[$i], $old[$j]] = [$old[$j], $old[$i]];
        }

        $statuses = [
            ...$old,
            ...array_fill(0, self::STATUS_SHARE['shipping'], OrderStatus::Shipping),
            ...array_fill(0, self::STATUS_SHARE['pending'], OrderStatus::Pending),
        ];

        return array_map(null, $dates, $statuses);
    }

    /**
     * @param  Collection<int, Product>  $products
     */
    private function createOrder(User $customer, Collection $products, Carbon $createdAt, OrderStatus $status): void
    {
        $lines = [];
        $lineCount = min(mt_rand(1, 4), $products->count());
        while (count($lines) < $lineCount) {
            $product = $products[mt_rand(0, $products->count() - 1)];
            $lines[$product->id] ??= [$product, mt_rand(1, 3)];
        }

        $subtotal = array_sum(array_map(fn (array $line) => $line[0]->price * $line[1], $lines));
        $shippingFee = Cart::shippingFeeFor($subtotal);

        // Đơn đã xử lý thì cập nhật sau ngày đặt 1-3 ngày, nhưng không vượt quá hiện tại.
        $updatedAt = $status === OrderStatus::Pending
            ? $createdAt->copy()
            : $createdAt->copy()->addHours(mt_rand(6, 72))->min(now());

        $order = new Order([
            'code' => $this->newCode($createdAt),
            'user_id' => $customer->id,
            'recipient_name' => $customer->name,
            'phone' => $customer->phone ?? '09'.str_pad((string) mt_rand(0, 99_999_999), 8, '0', STR_PAD_LEFT),
            'address' => $customer->address ?? self::CUSTOMERS[0]['address'],
            'status' => $status,
            'payment_method' => 'cod',
            'subtotal' => $subtotal,
            'shipping_fee' => $shippingFee,
            'total' => $subtotal + $shippingFee,
        ]);
        $order->forceFill(['created_at' => $createdAt, 'updated_at' => $updatedAt])->save();

        foreach ($lines as [$product, $quantity]) {
            $order->items()->make([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'product_sku' => $product->sku,
                'unit_price' => $product->price,
                'quantity' => $quantity,
                'line_total' => $product->price * $quantity,
            ])->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();
        }
    }

    /**
     * Mã đơn cùng định dạng với PlaceOrder: MTM-ymd-XXXX theo ngày đặt.
     */
    private function newCode(Carbon $date): string
    {
        do {
            $suffix = '';
            for ($i = 0; $i < 4; $i++) {
                $suffix .= self::CODE_ALPHABET[mt_rand(0, strlen(self::CODE_ALPHABET) - 1)];
            }
            $code = 'MTM-'.$date->format('ymd').'-'.$suffix;
        } while (isset($this->usedCodes[$code]) || Order::query()->where('code', $code)->exists());

        $this->usedCodes[$code] = true;

        return $code;
    }
}
