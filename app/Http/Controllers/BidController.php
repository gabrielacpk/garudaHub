<?php

namespace App\Http\Controllers;

use App\Models\Bid;
use App\Models\Project;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BidController extends Controller
{
    public function store(Request $request, Project $project): RedirectResponse
    {
        $user = $request->user();
        if (!$user || !$user->isDeveloper()) {
            abort(403, 'Hanya developer yang dapat mengajukan penawaran.');
        }

        if (!$project->is_open) {
            return redirect()->route('projects.show', $project)
                ->with('err', 'Lelang sudah ditutup; penawaran tidak dapat diajukan.');
        }

        $validated = $request->validate([
            'harga' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'durasi' => ['required', 'integer', 'min:1', 'max:3650'],
            'proposal' => ['required', 'string', 'max:5000'],
        ], [
            'harga.required' => 'Harga penawaran wajib diisi.',
            'harga.integer' => 'Harga harus berupa bilangan bulat.',
            'harga.min' => 'Harga penawaran harus lebih dari 0.',
            'harga.max' => 'Harga penawaran melebihi batas wajar.',
            'durasi.required' => 'Durasi pengerjaan wajib diisi.',
            'durasi.integer' => 'Durasi harus berupa bilangan bulat (hari).',
            'durasi.min' => 'Durasi minimal 1 hari.',
            'durasi.max' => 'Durasi maksimal 3650 hari.',
            'proposal.required' => 'Proposal penawaran wajib diisi.',
            'proposal.max' => 'Proposal maksimal 5000 karakter.',
        ]);

        $alreadyBid = Bid::where('project_id', $project->id)
            ->where('developer_id', $user->id)
            ->exists();

        if ($alreadyBid) {
            return redirect()->route('projects.show', $project)
                ->with('err', 'Anda sudah mengajukan penawaran untuk proyek ini.');
        }

        try {
            Bid::create([
                'project_id' => $project->id,
                'developer_id' => $user->id,
                'harga' => (int) $validated['harga'],
                'durasi' => (int) $validated['durasi'],
                'proposal' => trim($validated['proposal']),
                'is_winner' => false,
            ]);
        } catch (QueryException $ex) {
            if (in_array((string) $ex->getCode(), ['23000', '23505'], true)) {
                return redirect()->route('projects.show', $project)
                    ->with('err', 'Anda sudah mengajukan penawaran untuk proyek ini.');
            }
            throw $ex;
        }

        return redirect()->route('projects.show', $project)->with('ok', 'Penawaran berhasil dikirim.');
    }

    public function pickWinner(Request $request, Project $project, Bid $bid): RedirectResponse
    {
        $user = $request->user();
        if (!$user || !$user->isKlien() || (int) $project->client_id !== (int) $user->id) {
            abort(403, 'Anda tidak berhak memilih pemenang untuk proyek ini.');
        }

        if ((int) $bid->project_id !== (int) $project->id) {
            abort(404);
        }

        $closed = DB::transaction(function () use ($project, $bid): bool {
            $lockedProject = Project::whereKey($project->id)->lockForUpdate()->firstOrFail();

            if ($lockedProject->status !== 'terbuka') {
                return false;
            }

            Bid::where('project_id', $lockedProject->id)->update(['is_winner' => false]);
            $bid->update(['is_winner' => true]);
            $lockedProject->update(['status' => 'ditutup']);

            return true;
        });

        if (!$closed) {
            return redirect()->route('projects.show', $project)
                ->with('err', 'Proyek sudah ditutup.');
        }

        return redirect()->route('projects.show', $project)->with('ok', 'Pemenang dipilih dan proyek ditutup.');
    }
}
