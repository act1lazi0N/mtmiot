<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserController extends Controller
{
    /** @var array<string, string> Bộ lọc trạng thái: khóa trên URL => nhãn hiển thị. */
    public const STATES = [
        'active' => 'Đang hoạt động',
        'locked' => 'Đã khóa',
    ];

    /**
     * Danh sách người dùng, có tìm kiếm và lọc theo vai trò, trạng thái khóa.
     */
    public function index(Request $request): View
    {
        // Tham số trên URL có thể bị sửa tay (ví dụ ?q[]=x), nên chỉ nhận chuỗi.
        $rawSearch = $request->query('q');
        $search = is_string($rawSearch) ? trim(mb_substr($rawSearch, 0, 100)) : '';
        $rawRole = $request->query('role');
        $role = is_string($rawRole) ? UserRole::tryFrom($rawRole) : null;
        $rawState = $request->query('state');
        $state = is_string($rawState) && isset(self::STATES[$rawState]) ? $rawState : '';

        $users = User::query()
            ->withCount('orders')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($role, fn ($query) => $query->where('role', $role->value))
            ->when($state !== '', fn ($query) => $query->where('is_locked', $state === 'locked'))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
            'role' => $role?->value ?? '',
            'roles' => UserRole::cases(),
            'state' => $state,
            'states' => self::STATES,
        ]);
    }

    /**
     * Khóa hoặc mở khóa tài khoản. Khi khóa thì xóa luôn phiên đăng nhập để người đó bị đăng xuất ngay.
     */
    public function toggleLock(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['admin' => 'Không thể khóa tài khoản của chính bạn.']);
        }

        if (! $user->is_locked && $user->isAdmin()) {
            return back()->withErrors(['admin' => 'Không thể khóa tài khoản quản trị viên khác.']);
        }

        $locking = ! $user->is_locked;

        DB::transaction(function () use ($user, $locking): void {
            $user->forceFill(['is_locked' => $locking]);

            if ($locking) {
                // Đổi remember_token để cookie "ghi nhớ đăng nhập" cũ hết hiệu lực.
                $user->setRememberToken(Str::random(60));
                DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            }

            $user->save();
        });

        return back()->with('status', $locking
            ? "Đã khóa tài khoản {$user->name}."
            : "Đã mở khóa tài khoản {$user->name}.");
    }
}
