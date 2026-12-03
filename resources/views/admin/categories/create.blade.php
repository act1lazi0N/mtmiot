<x-layouts.admin title="Thêm danh mục">
    <form method="POST" action="{{ route('admin.categories.store') }}" class="max-w-2xl space-y-4">
        @csrf
        @include('admin.categories._form')
    </form>
</x-layouts.admin>
