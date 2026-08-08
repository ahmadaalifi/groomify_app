@extends('layouts.admin', ['title' => 'Capster Admin · Groomify', 'heading' => 'Kelola Capster'])

@section('content')
    <div class="page-stack admin-page-stack">
        <section class="table-panel">
            <div class="table-panel-top admin-table-toolbar admin-crud-toolbar">
                <div>
                    <h2>Daftar Capster</h2>
                    <p class="muted">Daftar capster ditampilkan dalam tabel agar edit dan hapus lebih cepat.</p>
                </div>

                <a class="btn btn-dark" href="{{ route('admin.barbers.create') }}">Tambah Capster</a>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Capster</th>
                            <th>Peran</th>
                            <th>Pengalaman</th>
                            <th>Rating</th>
                            <th>Urutan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($barbers as $barber)
                            <tr>
                                <td>
                                    <strong>{{ $barber->name }}</strong>
                                    <div class="muted">{{ $barber->slug }}</div>
                                    <div class="muted">{{ $barber->specialty }}</div>
                                </td>
                                <td>{{ $barber->role }}</td>
                                <td>{{ $barber->experience_years }} tahun</td>
                                <td>
                                    <strong>{{ number_format((float) $barber->rating, 1) }}</strong>
                                    <div class="muted">{{ $barber->reviews_count }} ulasan</div>
                                </td>
                                <td>
                                    <strong>#{{ $barber->sort_order }}</strong>
                                    <div class="muted">{{ $barber->reservations_count }} reservasi</div>
                                </td>
                                <td>
                                    <div class="admin-table-actions">
                                        <a class="btn btn-outline btn-table" href="{{ route('admin.barbers.edit', $barber) }}">Edit</a>
                                        <form method="POST" action="{{ route('admin.barbers.destroy', $barber) }}" onsubmit="return confirm('Hapus capster {{ addslashes($barber->name) }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-outline btn-table btn-danger" type="submit">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="empty-copy">Belum ada capster. Tambahkan capster baru dari tombol di kanan atas.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
