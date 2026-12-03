{{-- Form dùng chung cho thêm và sửa danh mục --}}
<div class="space-y-5 rounded-xl border border-slate-200 bg-white p-5">
    <div>
        <label for="name" class="form-label">Tên danh mục</label>
        <input id="name" type="text" name="name" value="{{ old('name', $category->name) }}" required maxlength="255" class="form-input" autofocus>
        @error('name') <p class="form-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="slug" class="form-label">Đường dẫn</label>
        <input id="slug" type="text" name="slug" value="{{ old('slug', $category->slug) }}" maxlength="255" class="form-input font-mono" placeholder="Để trống sẽ tạo từ tên">
        @error('slug') <p class="form-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="description" class="form-label">Mô tả</label>
        <textarea id="description" name="description" rows="3" maxlength="1000" class="form-input">{{ old('description', $category->description) }}</textarea>
        @error('description') <p class="form-error">{{ $message }}</p> @enderror
    </div>

    <div class="max-w-40">
        <label for="sort_order" class="form-label">Thứ tự</label>
        <input id="sort_order" type="number" name="sort_order" value="{{ old('sort_order', $category->sort_order) }}" min="0" max="65535" class="form-input">
        <p class="mt-1.5 text-xs text-slate-500">Số nhỏ đứng trước.</p>
        @error('sort_order') <p class="form-error">{{ $message }}</p> @enderror
    </div>
</div>

<div class="flex gap-3">
    <button type="submit" class="btn-primary">Lưu</button>
    <a href="{{ route('admin.categories.index') }}" class="btn-secondary">Hủy</a>
</div>
