<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Đăng xuất ngay người dùng đang đăng nhập nếu admin vừa khóa tài khoản của họ.
 */
class EnsureUserIsNotLocked
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->is_locked) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => __('Tài khoản của bạn đã bị khóa. Vui lòng liên hệ cửa hàng.')]);
        }

        return $next($request);
    }
}
