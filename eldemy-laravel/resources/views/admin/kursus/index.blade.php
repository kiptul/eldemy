@extends('admin.layout')

@section('judul', 'Kursus Marketplace')

@section('konten')
    <h1>Kursus Marketplace</h1>
    <p class="sub">Pantau katalog kursus komersial: siapa instrukturnya, berapa pembelinya.</p>

    <div style="display:flex;gap:14px;margin-bottom:18px;flex-wrap:wrap;">
        <div class="card" style="min-width:150px;"><div style="color:#999;font-size:12px;font-weight:700;text-transform:uppercase;">Total Kursus</div><div style="font-family:'Outfit',sans-serif;font-size:28px;font-weight:800;color:var(--pink);">{{ $ringkas['total'] }}</div></div>
        <div class="card" style="min-width:150px;"><div style="color:#999;font-size:12px;font-weight:700;text-transform:uppercase;">Berbayar</div><div style="font-family:'Outfit',sans-serif;font-size:28px;font-weight:800;color:var(--pink);">{{ $ringkas['berbayar'] }}</div></div>
        <div class="card" style="min-width:150px;"><div style="color:#999;font-size:12px;font-weight:700;text-transform:uppercase;">Pembelian Sukses</div><div style="font-family:'Outfit',sans-serif;font-size:28px;font-weight:800;color:var(--pink);">{{ $ringkas['pembelian'] }}</div></div>
    </div>

    <div class="card" style="padding:6px 18px 18px;">
        <form method="GET" action="{{ route('admin.kursus.index') }}" style="padding:14px 0 4px;display:flex;gap:10px;flex-wrap:wrap;">
            <input type="text" name="q" value="{{ $q }}" placeholder="Cari judul / instruktur…" style="max-width:260px;">
            <select name="harga" onchange="this.form.submit()" style="max-width:150px;">
                <option value="">Semua harga</option>
                <option value="gratis" @selected($harga==='gratis')>Gratis</option>
                <option value="berbayar" @selected($harga==='berbayar')>Berbayar</option>
            </select>
            <button class="btn-outline" type="submit">Cari</button>
        </form>
        <table>
            <thead><tr><th>Kursus</th><th>Instruktur</th><th>Harga</th><th>Materi</th><th>Pembeli</th><th style="width:90px;">Aksi</th></tr></thead>
            <tbody>
                @forelse($items as $c)
                    <tr>
                        <td style="font-weight:600;max-width:320px;">{{ $c->title }}<div style="font-weight:400;font-size:12px;color:#999;">{{ $c->category }} · {{ $c->skill_level }}</div></td>
                        <td>{{ $c->instructor?->name ?? '—' }}<div style="font-size:12px;color:#999;">{{ $c->instructor?->email }}</div></td>
                        <td>@if(($c->base_price ?? 0) > 0)<span class="chip chip-orange">Rp {{ number_format($c->base_price, 0, ',', '.') }}</span>@else<span class="chip chip-teal">Gratis</span>@endif</td>
                        <td>{{ $c->materials_count }}</td>
                        <td><span class="chip chip-pink">{{ $c->pembeli_count }}</span></td>
                        <td>
                            <form method="POST" action="{{ route('admin.kursus.destroy', $c->id) }}" onsubmit="return confirm('Hapus kursus \'{{ $c->title }}\' dari katalog?')">
                                @csrf @method('DELETE')<button class="btn-danger btn-kecil" style="border:0;border-radius:10px;cursor:pointer;">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="color:#999;text-align:center;padding:20px;">Nggak ada kursus yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $items->links('vendor.pagination.eldemy') }}
    </div>
@endsection
