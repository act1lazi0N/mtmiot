<x-layouts.app title="Đăng ký">
    <div class="mx-auto max-w-md">
        <div class="rounded-md border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <h1 class="text-2xl font-bold">Tạo tài khoản</h1>
            <p class="mt-1 text-sm text-slate-600">Đăng ký miễn phí để mua linh kiện tại MTMIoT.</p>

            <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="name" class="form-label">Họ tên</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name"
                           class="form-input" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    @error('name')
                        <p id="name-error" class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="form-label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                           class="form-input" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email')
                        <p id="email-error" class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="form-label">Mật khẩu</label>
                    <input id="password" type="password" name="password" required autocomplete="new-password"
                           class="form-input" aria-describedby="password-hint @error('password') password-error @enderror"
                           @error('password') aria-invalid="true" @enderror>
                    <p id="password-hint" class="mt-1.5 text-xs text-slate-500">Tối thiểu 8 ký tự.</p>
                    @error('password')
                        <p id="password-error" class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="form-label">Nhập lại mật khẩu</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="form-input">
                </div>

                <button type="submit" class="btn-primary w-full">Đăng ký</button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-600">
                Đã có tài khoản?
                <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:underline">Đăng nhập</a>
            </p>
        </div>
    </div>
</x-layouts.app>
