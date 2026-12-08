@extends('layouts.app')

@section('title', 'Dasbor')

@section('content')
    <div class="card">
        <h1>Dasbor — {{ $user->nama }} ({{ $user->role }})</h1>
        @if($user->isKlien())
            <p><a class="btn sm" href="{{ route('projects.create') }}">Pasang Proyek Baru</a></p>
        @endif
    </div>

    @if($user->isKlien())
        <div class="card">
            <h2>Proyek Saya ({{ $myProjects->count() }})</h2>
            @if($myProjects->isEmpty())
                <p>Belum ada proyek yang dipasang.</p>
            @else
                <table>
                    <tr>
                        <th>Judul</th>
                        <th>Kategori</th>
                        <th>Budget</th>
                        <th>Batas Lelang</th>
                        <th>Status</th>
                        <th>Penawaran</th>
                    </tr>
                    @foreach($myProjects as $p)
                        <tr>
                            <td><a href="{{ route('projects.show', $p) }}">{{ $p->judul }}</a></td>
                            <td>{{ $p->kategori }}</td>
                            <td>{{ $p->formatted_budget }}</td>
                            <td>{{ optional($p->batas_lelang)->format('Y-m-d') }}</td>
                            <td><span class="badge {{ $p->status === 'terbuka' ? 'open' : 'closed' }}">{{ $p->status }}</span></td>
                            <td>{{ $p->bids_count }}</td>
                        </tr>
                    @endforeach
                </table>
            @endif
        </div>
    @endif

    @if($user->isDeveloper())
        <div class="card">
            <h2>Penawaran Saya ({{ $myBids->count() }})</h2>
            @if($myBids->isEmpty())
                <p>Belum ada penawaran yang dikirim.</p>
            @else
                <table>
                    <tr>
                        <th>Proyek</th>
                        <th>Klien</th>
                        <th>Harga</th>
                        <th>Durasi</th>
                        <th>Status Proyek</th>
                        <th>Status Penawaran</th>
                    </tr>
                    @foreach($myBids as $b)
                        <tr class="{{ $b->is_winner ? 'winner' : '' }}">
                            <td><a href="{{ route('projects.show', $b->project) }}">{{ $b->project->judul ?? '-' }}</a></td>
                            <td>{{ $b->project->client->nama ?? '-' }}</td>
                            <td>{{ $b->formatted_harga }}</td>
                            <td>{{ $b->durasi }} hari</td>
                            <td>
                                <span class="badge {{ ($b->project->status ?? '') === 'terbuka' ? 'open' : 'closed' }}">
                                    {{ $b->project->status ?? '-' }}
                                </span>
                            </td>
                            <td>
                                @if($b->is_winner)
                                    <span class="badge win">Pemenang</span>
                                @elseif(($b->project->status ?? '') === 'ditutup')
                                    <span class="muted">Belum terpilih</span>
                                @else
                                    <span class="muted">Menunggu</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </table>
            @endif
        </div>
    @endif
@endsection
