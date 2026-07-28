@extends('layouts.admin', ['title' => 'Capster Admin · Groomify', 'heading' => 'Kelola Capster'])

@section('content')
    <div class="page-stack admin-page-stack">
        <div class="admin-management-grid">
            <section class="table-panel admin-form-panel">
                <div>
                    <h2>Tambah Capster</h2>
                    <p class="muted">Tambahkan capster baru lengkap dengan spesialisasi dan urutan tampil.</p>
                </div>

                <form class="form-grid" method="POST" action="{{ route('admin.barbers.store') }}">
                    @csrf
                    <div class="two-columns">
                        <label>
                            <span>Nama Capster</span>
                            <input name="name" type="text" placeholder="Nama capster" required>
                        </label>
                        <label>
                            <span>Peran</span>
                            <input name="role" type="text" placeholder="Senior Capster" required>
                        </label>
                    </div>
                    <div class="two-columns">
                        <label>
                            <span>Pengalaman (tahun)</span>
                            <input name="experience_years" type="number" min="0" max="60" placeholder="5" required>
                        </label>
                        <label>
                            <span>Rating</span>
                            <input name="rating" type="number" min="0" max="5" step="0.1" placeholder="4.8" required>
                        </label>
                    </div>
                    <label>
                        <span>Spesialisasi</span>
                        <input name="specialty" type="text" placeholder="Fade, beard styling, classic cut" required>
                    </label>
                    <div class="two-columns">
                        <label>
                            <span>Catatan Ketersediaan</span>
                            <input name="availability_note" type="text" placeholder="Tersedia hari ini · 13:00 WIB">
                        </label>
                        <label>
                            <span>Urutan Tampil</span>
                            <input name="sort_order" type="number" min="0" max="255" placeholder="1" required>
                        </label>
                    </div>
                    <button class="btn btn-dark" type="submit">Tambah Capster</button>
                </form>
            </section>

            <section class="table-panel">
                <div>
                    <h2>Daftar Capster</h2>
                    <p class="muted">Perbarui data capster, rating, spesialisasi, dan urutan tampil.</p>
                </div>

                <div class="admin-edit-list">
                    @foreach ($barbers as $barber)
                        <article class="admin-edit-card">
                            <div class="admin-edit-card-head">
                                <div>
                                    <strong>{{ $barber->name }}</strong>
                                    <p class="muted">{{ $barber->slug }}</p>
                                </div>
                                <span class="detail-pill">★ {{ number_format((float) $barber->rating, 1) }}</span>
                            </div>

                            <form class="form-grid" method="POST" action="{{ route('admin.barbers.update', $barber) }}">
                                @csrf
                                @method('PATCH')
                                <div class="two-columns">
                                    <label>
                                        <span>Nama</span>
                                        <input name="name" type="text" value="{{ $barber->name }}" required>
                                    </label>
                                    <label>
                                        <span>Slug</span>
                                        <input name="slug" type="text" value="{{ $barber->slug }}" required>
                                    </label>
                                </div>
                                <div class="two-columns">
                                    <label>
                                        <span>Peran</span>
                                        <input name="role" type="text" value="{{ $barber->role }}" required>
                                    </label>
                                    <label>
                                        <span>Spesialisasi</span>
                                        <input name="specialty" type="text" value="{{ $barber->specialty }}" required>
                                    </label>
                                </div>
                                <div class="two-columns">
                                    <label>
                                        <span>Pengalaman</span>
                                        <input name="experience_years" type="number" min="0" max="60" value="{{ $barber->experience_years }}" required>
                                    </label>
                                    <label>
                                        <span>Rating</span>
                                        <input name="rating" type="number" min="0" max="5" step="0.1" value="{{ number_format((float) $barber->rating, 1, '.', '') }}" required>
                                    </label>
                                </div>
                                <div class="two-columns">
                                    <label>
                                        <span>Ketersediaan</span>
                                        <input name="availability_note" type="text" value="{{ $barber->availability_note }}">
                                    </label>
                                    <label>
                                        <span>Urutan Tampil</span>
                                        <input name="sort_order" type="number" min="0" max="255" value="{{ $barber->sort_order }}" required>
                                    </label>
                                </div>
                                <button class="btn btn-dark" type="submit">Simpan Perubahan</button>
                            </form>
                        </article>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
@endsection
