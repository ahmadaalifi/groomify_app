@extends('layouts.admin', ['title' => 'Layanan Admin · Groomify', 'heading' => 'Kelola Layanan'])

@section('content')
    <div class="page-stack admin-page-stack">
        <section class="table-panel">
            <div class="table-panel-top admin-table-toolbar admin-crud-toolbar">
                <div>
                    <h2>Daftar Layanan</h2>
                    <p class="muted">Daftar layanan ditampilkan dalam tabel agar lebih mudah dikelola.</p>
                </div>

                <a class="btn btn-dark" href="{{ route('admin.services.create') }}">Tambah Layanan</a>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Layanan</th>
                            <th>Durasi</th>
                            <th>Harga</th>
                            <th>Badge</th>
                            <th>Pemakaian</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($services as $service)
                            <tr>
                                <td>
                                    <strong>{{ $service->name }}</strong>
                                    <div class="muted">{{ $service->slug }}</div>
                                    <div class="muted">{{ \Illuminate\Support\Str::limit($service->description, 70) }}</div>
                                </td>
                                <td>{{ $service->duration_minutes }} menit</td>
                                <td>Rp{{ number_format((int) $service->price, 0, ',', '.') }}</td>
                                <td>{{ $service->badge ?: '-' }}</td>
                                <td>
                                    <strong>{{ $service->reservations_count }}</strong> reservasi
                                    <div class="muted">{{ $service->reviews_count }} ulasan</div>
                                </td>
                                <td>
                                    <div class="admin-table-actions">
                                        <a class="btn btn-outline btn-table" href="{{ route('admin.services.edit', $service) }}">Edit</a>
                                        <form method="POST" action="{{ route('admin.services.destroy', $service) }}" onsubmit="return confirm('Hapus layanan {{ addslashes($service->name) }}?')">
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
                                    <div class="empty-copy">Belum ada layanan. Tambahkan layanan baru dari tombol di kanan atas.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
