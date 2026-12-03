@use('App\Http\Requests\Admin\ProductRequest')

@php
    $images = $product->exists ? $product->images : collect();
    $remainingSlots = max(0, ProductRequest::MAX_IMAGES - $images->count());
@endphp

{{-- Form dùng chung cho thêm và sửa sản phẩm --}}
<div class="grid gap-4 lg:grid-cols-3">
    <div class="space-y-5 rounded-xl border border-slate-200 bg-white p-5 lg:col-span-2">
        <div>
            <label for="name" class="form-label">Tên sản phẩm</label>
            <input id="name" type="text" name="name" value="{{ old('name', $product->name) }}" required maxlength="255" class="form-input">
            @error('name') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="slug" class="form-label">Đường dẫn</label>
                <input id="slug" type="text" name="slug" value="{{ old('slug', $product->slug) }}" maxlength="255" class="form-input font-mono" placeholder="Để trống sẽ tạo từ tên">
                @error('slug') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="sku" class="form-label">Mã SKU</label>
                <input id="sku" type="text" name="sku" value="{{ old('sku', $product->sku) }}" maxlength="50" class="form-input font-mono">
                @error('sku') <p class="form-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="short_description" class="form-label">Mô tả ngắn</label>
            <textarea id="short_description" name="short_description" rows="2" maxlength="500" class="form-input" placeholder="Để trống sẽ lấy từ đầu mô tả chi tiết">{{ old('short_description', $product->short_description) }}</textarea>
            @error('short_description') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="description" class="form-label">Mô tả chi tiết</label>
            <textarea id="description" name="description" rows="12" class="form-input" data-editor>{{ old('description', $product->description) }}</textarea>
            @error('description') <p class="form-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="space-y-4">
        <div class="space-y-5 rounded-xl border border-slate-200 bg-white p-5">
            <div>
                <label for="category_id" class="form-label">Danh mục</label>
                <select id="category_id" name="category_id" required class="form-input">
                    <option value="">Chọn danh mục</option>
                    @foreach ($categories as $option)
                        <option value="{{ $option->id }}" @selected((int) old('category_id', $product->category_id) === $option->id)>{{ $option->name }}</option>
                    @endforeach
                </select>
                @error('category_id') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="brand" class="form-label">Thương hiệu</label>
                <input id="brand" type="text" name="brand" value="{{ old('brand', $product->brand) }}" maxlength="100" class="form-input">
                @error('brand') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="price" class="form-label">Giá bán (₫)</label>
                    <input id="price" type="number" name="price" value="{{ old('price', $product->price) }}" required min="0" step="1" class="form-input">
                    @error('price') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="compare_at_price" class="form-label">Giá gốc (₫)</label>
                    <input id="compare_at_price" type="number" name="compare_at_price" value="{{ old('compare_at_price', $product->compare_at_price) }}" min="0" step="1" class="form-input" placeholder="Không giảm giá">
                    @error('compare_at_price') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="stock" class="form-label">Tồn kho</label>
                <input id="stock" type="number" name="stock" value="{{ old('stock', $product->stock) }}" required min="0" step="1" class="form-input">
                @error('stock') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" class="size-4 accent-brand-600" @checked(old('is_active', $product->is_active))>
                Hiện trên cửa hàng
            </label>
        </div>

        <div class="space-y-3 rounded-xl border border-slate-200 bg-white p-5">
            <p class="form-label mb-0">Ảnh sản phẩm</p>

            @if ($images->isNotEmpty())
                <ul class="grid grid-cols-3 gap-2">
                    @foreach ($images as $image)
                        <li class="relative">
                            <x-product-image :src="$image->url()" :alt="$product->name" class="aspect-square w-full rounded-md border border-slate-200 bg-white" />
                            @if ($loop->first)
                                <span class="absolute top-1 left-1 rounded bg-brand-600 px-1.5 text-[11px] font-medium text-white">Ảnh chính</span>
                            @endif
                            <button type="submit" form="delete-image-{{ $image->id }}" class="absolute top-1 right-1 grid size-6 place-items-center rounded-full bg-white/90 text-red-600 shadow hover:bg-red-50" aria-label="Xóa ảnh">&times;</button>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($remainingSlots > 0)
                <input id="images" type="file" name="images[]" accept=".jpg,.jpeg,.png,.webp" multiple class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-slate-200">
                <p class="text-xs text-slate-500">JPG, PNG hoặc WEBP, mỗi ảnh tối đa 2 MB. Còn thêm được {{ $remainingSlots }} ảnh.</p>
            @else
                <p class="text-xs text-slate-500">Đã đủ {{ ProductRequest::MAX_IMAGES }} ảnh. Xóa bớt nếu muốn thêm ảnh mới.</p>
            @endif
            @error('images') <p class="form-error">{{ $message }}</p> @enderror
            @error('images.*') <p class="form-error">{{ $message }}</p> @enderror
        </div>
    </div>
</div>

<div class="flex gap-3">
    <button type="submit" class="btn-primary">Lưu</button>
    <a href="{{ route('admin.products.index') }}" class="btn-secondary">Hủy</a>
</div>
