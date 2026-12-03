<x-layouts.admin title="Người dùng">
    {{-- Bộ lọc gửi bằng GET để giữ trên URL khi chuyển trang --}}
    <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-3">
        <div class="min-w-48 flex-1">
            <label for="q" class="form-label">Tìm kiếm</label>
            <input id="q" type="search" name="q" value="{{ $search }}" placeholder="Tên, email hoặc số điện thoại" class="form-input py-2">
        </div>
        <div>
            <label for="role" class="form-label">Vai trò</label>
            <select id="role" name="role" class="form-input w-auto py-2">
                <option value="">Tất cả</option>
                @foreach ($roles as $option)
                    <option value="{{ $option->value }}" @selected($role === $option->value)>{{ $option->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="state" class="form-label">Trạng thái</label>
            <select id="state" name="state" class="form-input w-auto py-2">
                <option value="">Tất cả</option>
                @foreach ($states as $value => $label)
                    <option value="{{ $value }}" @selected($state === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn-primary py-2">Lọc</button>
        @if ($search !== '' || $role !== '' || $state !== '')
            <a href="{{ route('admin.users.index') }}" class="btn-secondary py-2">Bỏ lọc</a>
        @endif
    </form>

    <p class="text-sm text-slate-500">{{ $users->total() }} người dùng</p>

    @if ($users->isEmpty())
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center text-slate-600">
            Không có người dùng phù hợp.
        </div>
    @else
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Họ tên</th>
                        <th scope="col" class="px-4 py-3 font-medium">Email</th>
                        <th scope="col" class="px-4 py-3 font-medium">Điện thoại</th>
                        <th scope="col" class="px-4 py-3 font-medium">Vai trò</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Đơn hàng</th>
                        <th scope="col" class="px-4 py-3 font-medium">Ngày tạo</th>
                        <th scope="col" class="px-4 py-3 font-medium">Trạng thái</th>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Thao tác</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($users as $user)
                        @php
                            $isSelf = $user->is(auth()->user());
                            // Chỉ cho khóa khách hàng; tài khoản đã khóa thì luôn mở được (trừ chính mình).
                            $canToggle = ! $isSelf && ($user->is_locked || ! $user->isAdmin());
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium">
                                {{ $user->name }}
                                @if ($isSelf)
                                    <span class="text-xs font-normal text-slate-500">(bạn)</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $user->email }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $user->phone ?: '—' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span @class([
                                    'inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
                                    'bg-brand-50 text-brand-700' => $user->isAdmin(),
                                    'bg-slate-100 text-slate-700' => ! $user->isAdmin(),
                                ])>{{ $user->role->label() }}</span>
                            </td>
                            <td class="px-4 py-3 text-right">{{ $user->orders_count }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $user->created_at?->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if ($user->is_locked)
                                    <span class="inline-flex rounded-full bg-red-50 px-2 py-0.5 text-xs font-medium text-red-700">Đã khóa</span>
                                @else
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700">Hoạt động</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if ($canToggle)
                                    <form method="POST" action="{{ route('admin.users.lock', $user) }}"
                                          onsubmit="return confirm(@js(($user->is_locked ? 'Mở khóa tài khoản ' : 'Khóa tài khoản ').$user->name.'?'))">
                                        @csrf
                                        @method('PATCH')
                                        @if ($user->is_locked)
                                            <button type="submit" class="text-sm font-medium text-brand-700 hover:underline">Mở khóa</button>
                                        @else
                                            <button type="submit" class="text-sm font-medium text-red-600 hover:underline">Khóa</button>
                                        @endif
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div>{{ $users->links() }}</div>
    @endif
</x-layouts.admin>
