@csrf
@isset($service)
    @method('PATCH')
@endisset

<div class="form-grid">
    <label>
        <span>Nama Layanan</span>
        <input name="name" type="text" value="{{ old('name', $service->name ?? '') }}" placeholder="Contoh: Signature Wash" required>
    </label>
    <label>
        <span>Deskripsi</span>
        <textarea name="description" placeholder="Jelaskan isi layanan ini." required>{{ old('description', $service->description ?? '') }}</textarea>
    </label>
    <div class="two-columns">
        <label>
            <span>Durasi (menit)</span>
            <input name="duration_minutes" type="number" min="15" max="300" value="{{ old('duration_minutes', $service->duration_minutes ?? '') }}" placeholder="60" required>
        </label>
        <label>
            <span>Harga</span>
            <input name="price" type="number" min="1" value="{{ old('price', $service->price ?? '') }}" placeholder="85000" required>
        </label>
    </div>
    <label>
        <span>Badge</span>
        <input name="badge" type="text" value="{{ old('badge', $service->badge ?? '') }}" placeholder="Best Seller">
    </label>

    @isset($service)
        <label>
            <span>Slug</span>
            <input name="slug" type="text" value="{{ old('slug', $service->slug) }}" required>
        </label>
    @endisset

    <div class="split-actions">
        <button class="btn btn-dark" type="submit">{{ $submitLabel }}</button>
        <a class="btn btn-outline" href="{{ route('admin.services.index') }}">Kembali</a>
    </div>
</div>
