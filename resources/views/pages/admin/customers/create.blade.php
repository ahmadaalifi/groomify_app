@extends('layouts.admin', ['title' => 'Tambah Pelanggan · Groomify', 'heading' => 'Tambah Pelanggan'])

@section('content')
    <div class="page-stack admin-page-stack">
        <a class="back-link" href="{{ route('admin.customers.index') }}">← Kembali ke daftar pelanggan</a>

        <section class="table-panel admin-form-page">
            <div class="page-intro">
                <div>
                    <h2>Tambah Pelanggan Baru</h2>
                    <p>Buat akun customer baru yang bisa langsung dipakai login dan reservasi.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.customers.store') }}">
                @php($submitLabel = 'Simpan Pelanggan')
                @include('pages.admin.customers._form')
            </form>
        </section>
    </div>
@endsection
