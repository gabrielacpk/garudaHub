<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Rating;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RatingController extends Controller
{
    public function store(Request $request, Project $project): RedirectResponse
    {
        // Hanya klien pemilik proyek yang boleh memberi rating
        $user = $request->user();
        if (!$user->isKlien() || (int) $project->client_id !== (int) $user->id) {
            abort(403, 'Anda tidak berhak memberi rating untuk proyek ini.');
        }

        $winner = $project->winnerBid;
        if ($project->status !== 'ditutup' || !$winner) {
            return back()->with('err', 'Rating hanya bisa diberikan setelah pemenang dipilih.');
        }

        $validated = $request->validate([
            'nilai' => ['required', 'integer', 'between:1,5'],
            'komentar' => ['nullable', 'string', 'max:500'],
        ], [
            'nilai.required' => 'Nilai rating wajib dipilih.',
            'nilai.between' => 'Nilai rating harus 1 sampai 5.',
            'komentar.max' => 'Komentar maksimal 500 karakter.',
        ]);

        // developer_id diambil dari database, bukan dari form
        $rating = Rating::firstOrCreate(
            ['project_id' => $project->id],
            [
                'developer_id' => $winner->developer_id,
                'nilai' => (int) $validated['nilai'],
                'komentar' => $validated['komentar'] ?? null,
            ]
        );

        if (!$rating->wasRecentlyCreated) {
            return back()->with('err', 'Proyek ini sudah diberi rating.');
        }

        return redirect()->route('projects.show', $project)->with('ok', 'Rating berhasil disimpan.');
    }
}
