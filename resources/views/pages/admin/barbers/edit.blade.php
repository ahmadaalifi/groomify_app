@extends('layouts.admin', ['title' => 'Edit Capster · Groomify', 'heading' => 'Edit Capster'])

@section('content')
    <div class="page-stack admin-page-stack">
        <a class="back-link" href="{{ route('admin.barbers.index') }}">← Kembali ke daftar capster</a>

        <section class="table-panel admin-form-page">
            <div class="page-intro">
                <div>
                    <h2>Edit Capster</h2>
                    <p>Perbarui data capster <strong>{{ $barber->name }}</strong>.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.barbers.update', $barber) }}">
                @php($submitLabel = 'Simpan Perubahan')
                @include('pages.admin.barbers._form', ['barber' => $barber])
            </form>
        </section>
    </div>
@endsection
