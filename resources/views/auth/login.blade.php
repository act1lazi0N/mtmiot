<x-layouts.app title="Đăng nhập">
    <div class="mx-auto max-w-md">
        <div class="rounded-md border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <h1 class="text-2xl font-bold">Đăng nhập</h1>
            <p class="mt-1 text-sm text-slate-600">Đăng nhập để thêm sản phẩm vào giỏ và đặt hàng.</p>

            <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="email" class="form-label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                           class="form-input" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email')
                        <p id="email-error" class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="form-label">Mật khẩu</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password"
                           class="form-input" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    @error('password')
                        <p id="password-error" class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="remember" class="size-4 rounded border-slate-300 accent-brand-600" @checked(old('remember'))>
                    Ghi nhớ đăng nhập
                </label>

                <button type="submit" class="btn-primary w-full">Đăng nhập</button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-600">
                Chưa có tài khoản?
                <a href="{{ route('register') }}" class="font-semibold text-brand-700 hover:underline">Đăng ký ngay</a>
            </p>
        </div>
    </div>
</x-layouts.app>
