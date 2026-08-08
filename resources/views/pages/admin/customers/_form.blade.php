@csrf
@isset($customer)
    @method('PATCH')
@endisset

<div class="form-grid">
    <div class="two-columns">
        <label>
            <span>Nama Pelanggan</span>
            <input name="name" type="text" value="{{ old('name', $customer->name ?? '') }}" placeholder="Nama lengkap pelanggan" required>
            @error('name')
                <small class="field-error">{{ $message }}</small>
            @enderror
        </label>
        <label>
            <span>Username</span>
            <input name="username" type="text" value="{{ old('username', $customer->username ?? '') }}" placeholder="Kosongkan untuk generate otomatis">
            @error('username')
                <small class="field-error">{{ $message }}</small>
            @enderror
        </label>
    </div>

    <div class="two-columns">
        <label>
            <span>Email</span>
            <input name="email" type="email" value="{{ old('email', $customer->email ?? '') }}" placeholder="nama@email.com" required>
            @error('email')
                <small class="field-error">{{ $message }}</small>
            @enderror
        </label>
        <label>
            <span>No. HP</span>
            <input name="phone" type="text" value="{{ old('phone', $customer->phone ?? '') }}" placeholder="+62 812 3456 7890" required>
            @error('phone')
                <small class="field-error">{{ $message }}</small>
            @enderror
        </label>
    </div>

    <div class="two-columns">
        <label>
            <span>{{ isset($customer) ? 'Password Baru' : 'Password' }}</span>
            <input name="password" type="password" placeholder="{{ isset($customer) ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' }}" {{ isset($customer) ? '' : 'required' }}>
            @error('password')
                <small class="field-error">{{ $message }}</small>
            @enderror
        </label>
        <label>
            <span>Konfirmasi Password</span>
            <input name="password_confirmation" type="password" placeholder="Ulangi password">
        </label>
    </div>

    <div class="split-actions">
        <button class="btn btn-dark" type="submit">{{ $submitLabel }}</button>
        <a class="btn btn-outline" href="{{ route('admin.customers.index') }}">Kembali</a>
    </div>
</div>
