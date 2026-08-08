@extends('layouts.admin', ['title' => 'Tambah Capster · Groomify', 'heading' => 'Tambah Capster'])

@section('content')
    <div class="page-stack admin-page-stack">
        <a class="back-link" href="{{ route('admin.barbers.index') }}">← Kembali ke daftar capster</a>

        <section class="table-panel admin-form-page">
            <div class="page-intro">
                <div>
                    <h2>Tambah Capster Baru</h2>
                    <p>Isi data capster baru lengkap dengan spesialisasi dan urutan tampil.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.barbers.store') }}">
                @php($submitLabel = 'Simpan Capster')
                @include('pages.admin.barbers._form')
            </form>
        </section>
    </div>
@endsection
