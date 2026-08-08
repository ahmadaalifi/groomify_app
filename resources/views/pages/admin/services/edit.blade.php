@extends('layouts.admin', ['title' => 'Edit Layanan · Groomify', 'heading' => 'Edit Layanan'])

@section('content')
    <div class="page-stack admin-page-stack">
        <a class="back-link" href="{{ route('admin.services.index') }}">← Kembali ke daftar layanan</a>

        <section class="table-panel admin-form-page">
            <div class="page-intro">
                <div>
                    <h2>Edit Layanan</h2>
                    <p>Perbarui data layanan <strong>{{ $service->name }}</strong>.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.services.update', $service) }}">
                @php($submitLabel = 'Simpan Perubahan')
                @include('pages.admin.services._form', ['service' => $service])
            </form>
        </section>
    </div>
@endsection
