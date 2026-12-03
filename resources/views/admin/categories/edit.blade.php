<x-layouts.admin title="Sửa danh mục">
    <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="max-w-2xl space-y-4">
        @csrf
        @method('PUT')
        @include('admin.categories._form')
    </form>
</x-layouts.admin>
