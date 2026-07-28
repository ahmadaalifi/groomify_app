@extends('layouts.admin', ['title' => 'Layanan Admin · Groomify', 'heading' => 'Kelola Layanan'])

@section('content')
    <div class="page-stack admin-page-stack">
        <div class="admin-management-grid">
            <section class="table-panel admin-form-panel">
                <div>
                    <h2>Tambah Layanan</h2>
                    <p class="muted">Tambahkan paket layanan baru untuk ditampilkan di aplikasi customer.</p>
                </div>

                <form class="form-grid" method="POST" action="{{ route('admin.services.store') }}">
                    @csrf
                    <label>
                        <span>Nama Layanan</span>
                        <input name="name" type="text" placeholder="Contoh: Signature Wash" required>
                    </label>
                    <label>
                        <span>Deskripsi</span>
                        <textarea name="description" placeholder="Jelaskan isi layanan ini." required></textarea>
                    </label>
                    <div class="two-columns">
                        <label>
                            <span>Durasi (menit)</span>
                            <input name="duration_minutes" type="number" min="15" max="300" placeholder="60" required>
                        </label>
                        <label>
                            <span>Harga</span>
                            <input name="price" type="number" min="1" placeholder="85000" required>
                        </label>
                    </div>
                    <label>
                        <span>Badge</span>
                        <input name="badge" type="text" placeholder="Best Seller">
                    </label>
                    <button class="btn btn-dark" type="submit">Tambah Layanan</button>
                </form>
            </section>

            <section class="table-panel">
                <div>
                    <h2>Daftar Layanan</h2>
                    <p class="muted">Edit nama, slug, harga, durasi, dan deskripsi layanan.</p>
                </div>

                <div class="admin-edit-list">
                    @foreach ($services as $service)
                        <article class="admin-edit-card">
                            <div class="admin-edit-card-head">
                                <div>
                                    <strong>{{ $service->name }}</strong>
                                    <p class="muted">{{ $service->slug }}</p>
                                </div>
                                <span class="detail-pill">{{ $service->badge ?: 'Layanan' }}</span>
                            </div>

                            <form class="form-grid" method="POST" action="{{ route('admin.services.update', $service) }}">
                                @csrf
                                @method('PATCH')
                                <div class="two-columns">
                                    <label>
                                        <span>Nama</span>
                                        <input name="name" type="text" value="{{ $service->name }}" required>
                                    </label>
                                    <label>
                                        <span>Slug</span>
                                        <input name="slug" type="text" value="{{ $service->slug }}" required>
                                    </label>
                                </div>
                                <label>
                                    <span>Deskripsi</span>
                                    <textarea name="description" required>{{ $service->description }}</textarea>
                                </label>
                                <div class="two-columns">
                                    <label>
                                        <span>Durasi</span>
                                        <input name="duration_minutes" type="number" min="15" max="300" value="{{ $service->duration_minutes }}" required>
                                    </label>
                                    <label>
                                        <span>Harga</span>
                                        <input name="price" type="number" min="1" value="{{ $service->price }}" required>
                                    </label>
                                </div>
                                <label>
                                    <span>Badge</span>
                                    <input name="badge" type="text" value="{{ $service->badge }}">
                                </label>
                                <button class="btn btn-dark" type="submit">Simpan Perubahan</button>
                            </form>
                        </article>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
@endsection
