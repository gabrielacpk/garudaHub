@extends('layouts.app')

@section('title', 'Pasang Proyek')

@section('content')
    <div class="card">
        <h1>Pasang Proyek</h1>
        <form method="post" action="{{ route('projects.store') }}">
            @csrf
            <label>Judul</label>
            <input name="judul" maxlength="200" required value="{{ old('judul') }}">

            <label>Kategori</label>
            <input name="kategori" maxlength="50" placeholder="Web, Mobile, Desain, Data, AI..." required value="{{ old('kategori') }}">

            <div class="row">
                <div>
                    <label>Budget Minimum (Rp)</label>
                    <input type="number" name="budget_min" min="0" required value="{{ old('budget_min', 0) }}">
                </div>
                <div>
                    <label>Budget Maksimum (Rp)</label>
                    <input type="number" name="budget_max" min="0" required value="{{ old('budget_max', 0) }}">
                </div>
                <div>
                    <label>Batas Lelang</label>
                    <input type="date" name="batas_lelang" required value="{{ old('batas_lelang') }}">
                </div>
            </div>

            <label>Deskripsi</label>
            <textarea name="deskripsi" maxlength="5000" required>{{ old('deskripsi') }}</textarea>

            <p><button type="submit">Simpan Proyek</button></p>
        </form>
    </div>
@endsection
