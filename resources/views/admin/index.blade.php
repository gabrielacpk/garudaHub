@extends('layouts.app')

@section('title', 'Admin')

@section('content')
    <div class="card">
        <h1>Panel Admin — Kelola Proyek</h1>
        <table>
            <tr>
                <th>Judul</th>
                <th>Klien</th>
                <th>Penawaran</th>
                <th>Status</th>
                <th>Ubah Status</th>
                <th>Aksi</th>
            </tr>
            @foreach($projects as $p)
                <tr>
                    <td><a href="{{ route('projects.show', $p) }}">{{ $p->judul }}</a></td>
                    <td>{{ $p->client->nama ?? '-' }}</td>
                    <td>{{ $p->bids_count }}</td>
                    <td><span class="badge {{ $p->status === 'terbuka' ? 'open' : 'closed' }}">{{ $p->status }}</span></td>
                    <td>
                        <form class="inline" method="post" action="{{ route('admin.projects.status', $p) }}">
                            @csrf
                            <select name="status">
                                <option value="terbuka" @selected($p->status === 'terbuka')>terbuka</option>
                                <option value="ditutup" @selected($p->status === 'ditutup')>ditutup</option>
                            </select>
                            <button class="sm" type="submit">Simpan</button>
                        </form>
                    </td>
                    <td>
                        <form class="inline" method="post" action="{{ route('admin.projects.destroy', $p) }}" onsubmit="return confirm('Hapus proyek beserta penawarannya?')">
                            @csrf
                            @method('DELETE')
                            <button class="sm sec" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </table>
    </div>

    <div class="card">
        <h2>Kelola Pengguna</h2>
        <table>
            <tr>
                <th>ID</th>
                <th>Nama</th>
                <th>Email</th>
                <th>Peran</th>
                <th>Aksi</th>
            </tr>
            @foreach($users as $u)
                <tr>
                    <td>{{ $u->id }}</td>
                    <td>{{ $u->nama }}</td>
                    <td>{{ $u->email }}</td>
                    <td>{{ $u->role }}</td>
                    <td>
                        @if((int) $u->id === (int) auth()->id())
                            <span class="muted">(akun Anda)</span>
                        @else
                            <form class="inline" method="post" action="{{ route('admin.users.role', $u) }}">
                                @csrf
                                <select name="role">
                                    <option value="klien" @selected($u->role === 'klien')>klien</option>
                                    <option value="developer" @selected($u->role === 'developer')>developer</option>
                                    <option value="admin" @selected($u->role === 'admin')>admin</option>
                                </select>
                                <button class="sm" type="submit">Ubah</button>
                            </form>
                            <form class="inline" method="post" action="{{ route('admin.users.destroy', $u) }}" onsubmit="return confirm('Hapus pengguna beserta proyek dan penawarannya?')">
                                @csrf
                                @method('DELETE')
                                <button class="sm sec" type="submit">Hapus</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </table>
    </div>
@endsection
