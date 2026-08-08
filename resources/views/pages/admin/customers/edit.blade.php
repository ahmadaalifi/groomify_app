@extends('layouts.admin', ['title' => 'Edit Pelanggan · Groomify', 'heading' => 'Edit Pelanggan'])

@section('content')
    <div class="page-stack admin-page-stack">
        <a class="back-link" href="{{ route('admin.customers.index') }}">← Kembali ke daftar pelanggan</a>

        <section class="table-panel admin-form-page">
            <div class="page-intro">
                <div>
                    <h2>Edit Pelanggan</h2>
                    <p>Perbarui data akun pelanggan <strong>{{ $customer->name }}</strong>.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.customers.update', $customer) }}">
                @php($submitLabel = 'Simpan Perubahan')
                @include('pages.admin.customers._form', ['customer' => $customer])
            </form>
        </section>
    </div>
@endsection
