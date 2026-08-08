@csrf
@isset($barber)
    @method('PATCH')
@endisset

<div class="form-grid">
    <div class="two-columns">
        <label>
            <span>Nama Capster</span>
            <input name="name" type="text" value="{{ old('name', $barber->name ?? '') }}" placeholder="Nama capster" required>
        </label>
        <label>
            <span>Peran</span>
            <input name="role" type="text" value="{{ old('role', $barber->role ?? '') }}" placeholder="Senior Capster" required>
        </label>
    </div>
    <div class="two-columns">
        <label>
            <span>Pengalaman (tahun)</span>
            <input name="experience_years" type="number" min="0" max="60" value="{{ old('experience_years', $barber->experience_years ?? '') }}" placeholder="5" required>
        </label>
        <label>
            <span>Rating</span>
            <input name="rating" type="number" min="0" max="5" step="0.1" value="{{ old('rating', isset($barber) ? number_format((float) $barber->rating, 1, '.', '') : '') }}" placeholder="4.8" required>
        </label>
    </div>
    <label>
        <span>Spesialisasi</span>
        <input name="specialty" type="text" value="{{ old('specialty', $barber->specialty ?? '') }}" placeholder="Fade, beard styling, classic cut" required>
    </label>
    <div class="two-columns">
        <label>
            <span>Catatan Ketersediaan</span>
            <input name="availability_note" type="text" value="{{ old('availability_note', $barber->availability_note ?? '') }}" placeholder="Tersedia hari ini · 13:00 WIB">
        </label>
        <label>
            <span>Urutan Tampil</span>
            <input name="sort_order" type="number" min="0" max="255" value="{{ old('sort_order', $barber->sort_order ?? '') }}" placeholder="1" required>
        </label>
    </div>

    @isset($barber)
        <label>
            <span>Slug</span>
            <input name="slug" type="text" value="{{ old('slug', $barber->slug) }}" required>
        </label>
    @endisset

    <div class="split-actions">
        <button class="btn btn-dark" type="submit">{{ $submitLabel }}</button>
        <a class="btn btn-outline" href="{{ route('admin.barbers.index') }}">Kembali</a>
    </div>
</div>
