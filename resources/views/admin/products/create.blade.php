<x-layouts.admin title="Thêm sản phẩm">
    <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        @include('admin.products._form')
    </form>
</x-layouts.admin>
