@extends('layouts.admin', ['title' => 'Pelanggan Admin · Groomify', 'heading' => 'Kelola Pelanggan'])

@section('content')
    <div class="page-stack admin-page-stack">
        <section class="table-panel">
            <div class="table-panel-top admin-table-toolbar admin-crud-toolbar">
                <div>
                    <h2>Daftar Pelanggan</h2>
                    <p class="muted">Kelola akun customer yang bisa login dan melakukan reservasi dari aplikasi.</p>
                </div>

                <a class="btn btn-dark" href="{{ route('admin.customers.create') }}">Tambah Pelanggan</a>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Pelanggan</th>
                            <th>Kontak</th>
                            <th>Aktivitas</th>
                            <th>Bergabung</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($customers as $customer)
                            <tr>
                                <td>
                                    <strong>{{ $customer->name }}</strong>
                                    <div class="muted">{{ $customer->username ?: '-' }}</div>
                                    <div class="muted">{{ $customer->email }}</div>
                                </td>
                                <td>{{ $customer->phone ?: '-' }}</td>
                                <td>
                                    <strong>{{ $customer->reservations_count }}</strong> reservasi
                                    <div class="muted">{{ $customer->reviews_count }} ulasan</div>
                                </td>
                                <td>
                                    <strong>{{ optional($customer->created_at)->format('d M Y') }}</strong>
                                    <div class="muted">{{ optional($customer->created_at)->format('H:i') }} WIB</div>
                                </td>
                                <td>
                                    <div class="admin-table-actions">
                                        <a class="btn btn-outline btn-table" href="{{ route('admin.customers.edit', $customer) }}">Edit</a>
                                        <form method="POST" action="{{ route('admin.customers.destroy', $customer) }}" onsubmit="return confirm('Hapus akun pelanggan {{ addslashes($customer->name) }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-outline btn-table btn-danger" type="submit">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="empty-copy">Belum ada akun pelanggan tambahan. Tambahkan akun baru dari tombol di kanan atas.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
