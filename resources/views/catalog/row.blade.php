<div class="list-row catalog-entry">
    <details>
        <summary>
            <span>{{ $entry->name }}</span>
            <span class="catalog-edit-label">Sửa</span>
        </summary>
        <form class="inline-form compact" method="POST" action="{{ route($resource.'.update', $entry) }}">
            @csrf
            @method('PATCH')
            <input name="name" value="{{ $entry->name }}" aria-label="Tên mới" maxlength="255" required>
            <button class="secondary-button">Lưu</button>
        </form>
    </details>
    <form class="catalog-delete" method="POST" action="{{ route($resource.'.destroy', $entry) }}" onsubmit="return confirm('Xóa mục này?')">
        @csrf
        @method('DELETE')
        <button class="text-danger">Xóa</button>
    </form>
</div>
