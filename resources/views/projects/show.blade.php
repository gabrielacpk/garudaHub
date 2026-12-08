@extends('layouts.app')

@section('title', $project->judul)

@section('content')
    @php
        $u = auth()->user();
        $owner = $u && $u->isKlien() && (int) $u->id === (int) $project->client_id;
        $open = $project->is_open;
    @endphp

    <div class="card">
        <h1>
            {{ $project->judul }}
            <span class="badge {{ $project->status === 'terbuka' ? 'open' : 'closed' }}">{{ $project->status }}</span>
        </h1>
        <p class="muted">
            Kategori: {{ $project->kategori }} |
            Klien: {{ $project->client->nama ?? '-' }} |
            Budget: {{ $project->formatted_budget }} |
            Batas lelang: {{ optional($project->batas_lelang)->format('Y-m-d') }}
        </p>
        <p style="white-space:pre-line;">{{ $project->deskripsi }}</p>
    </div>

    <div class="card">
        <h2>Penawaran ({{ $project->bids->count() }})</h2>
        @if($project->bids->isEmpty())
            <p>Belum ada penawaran.</p>
        @else
            <table>
                <tr>
                    <th>Developer</th>
                    <th>Harga</th>
                    <th>Durasi</th>
                    <th>Proposal</th>
                    <th></th>
                </tr>
                @foreach($project->bids as $b)
                    <tr class="{{ $b->is_winner ? 'winner' : '' }}">
                        <td>
                            {{ $b->developer->nama ?? '-' }}
                            @if($b->is_winner)
                                <span class="badge win">Pemenang</span>
                            @endif
                            <div class="muted">
                                @if($b->developer->ratings_count)
                                    &#9733; {{ number_format($b->developer->ratings_avg_nilai, 1) }} / 5 ({{ $b->developer->ratings_count }} rating)
                                @else
                                    Belum ada rating
                                @endif
                            </div>
                        </td>
                        <td>{{ $b->formatted_harga }}</td>
                        <td>{{ $b->durasi }} hari</td>
                        <td style="white-space:pre-line;">{{ $b->proposal }}</td>
                        <td>
                            @if($owner && $project->status === 'terbuka')
                                <form method="post" action="{{ route('bids.winner', [$project, $b]) }}" onsubmit="return confirm('Pilih penawaran ini sebagai pemenang?')">
                                    @csrf
                                    <button class="sm" type="submit">Pilih pemenang</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>

    @if($project->rating)
        <div class="card">
            <h2>Rating Developer</h2>
            <p>&#9733; {{ $project->rating->nilai }} / 5</p>
            <p style="white-space:pre-line;">{{ $project->rating->komentar }}</p>
        </div>
    @elseif($owner && $project->status === 'ditutup' && $project->bids->contains('is_winner', true))
        <div class="card">
            <h2>Beri Rating Developer</h2>
            <form method="post" action="{{ route('ratings.store', $project) }}">
                @csrf
                <label>Nilai</label>
                <select name="nilai" required>
                    @for($i = 5; $i >= 1; $i--)
                        <option value="{{ $i }}">{{ $i }}</option>
                    @endfor
                </select>
                <label>Komentar (opsional)</label>
                <textarea name="komentar" maxlength="500">{{ old('komentar') }}</textarea>
                <p><button type="submit">Kirim rating</button></p>
            </form>
        </div>
    @endif

    @if($u && $u->isDeveloper())
        @if($alreadyBid)
            <div class="card">
                <p class="muted">Anda sudah mengajukan penawaran untuk proyek ini.</p>
            </div>
        @elseif($open)
            <div class="card">
                <h2>Ajukan Penawaran</h2>
                <form method="post" action="{{ route('bids.store', $project) }}">
                    @csrf
                    <div class="row">
                        <div>
                            <label>Harga (Rp)</label>
                            <input type="number" name="harga" min="1" max="999999999999" required value="{{ old('harga') }}">
                        </div>
                        <div>
                            <label>Durasi (hari)</label>
                            <input type="number" name="durasi" min="1" max="3650" required value="{{ old('durasi') }}">
                        </div>
                    </div>
                    <label>Proposal</label>
                    <textarea name="proposal" maxlength="5000" required>{{ old('proposal') }}</textarea>
                    <p><button type="submit">Kirim penawaran</button></p>
                </form>
            </div>
        @else
            <div class="card"><p class="muted">Lelang sudah ditutup; penawaran tidak dapat diajukan.</p></div>
        @endif
    @elseif(!$u && $open)
        <div class="card"><p><a href="{{ route('login') }}">Masuk</a> sebagai developer untuk mengajukan penawaran.</p></div>
    @endif
@endsection
