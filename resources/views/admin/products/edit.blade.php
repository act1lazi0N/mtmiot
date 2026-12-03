<x-layouts.admin title="Sửa sản phẩm">
    <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        @method('PUT')
        @include('admin.products._form')
    </form>

    {{-- Form xóa ảnh nằm ngoài form chính (không lồng form); nút xóa gắn vào bằng thuộc tính form="" --}}
    @foreach ($product->images as $image)
        <form id="delete-image-{{ $image->id }}" method="POST" action="{{ route('admin.products.images.destroy', [$product, $image]) }}" onsubmit="return confirm('Xóa ảnh này?')" hidden>
            @csrf
            @method('DELETE')
        </form>
    @endforeach
</x-layouts.admin>
