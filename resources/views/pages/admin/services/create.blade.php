@extends('layouts.admin', ['title' => 'Tambah Layanan · Groomify', 'heading' => 'Tambah Layanan'])

@section('content')
    <div class="page-stack admin-page-stack">
        <a class="back-link" href="{{ route('admin.services.index') }}">← Kembali ke daftar layanan</a>

        <section class="table-panel admin-form-page">
            <div class="page-intro">
                <div>
                    <h2>Tambah Layanan Baru</h2>
                    <p>Isi data layanan baru yang akan ditampilkan di aplikasi customer.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.services.store') }}">
                @php($submitLabel = 'Simpan Layanan')
                @include('pages.admin.services._form')
            </form>
        </section>
    </div>
@endsection
