<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $q = mb_substr($q, 0, 100);

        $projects = Project::with(['client'])
            ->withCount('bids')
            ->search($q)
            ->orderByDesc('id')
            ->get();

        return view('projects.index', compact('projects', 'q'));
    }

    public function show(Request $request, Project $project): View
    {
        $project->load([
            'client',
            'rating',
            'bids' => fn ($query) => $query
                ->with(['developer' => fn ($dev) => $dev
                    ->withAvg('ratings', 'nilai')
                    ->withCount('ratings')])
                ->orderByDesc('is_winner')
                ->orderBy('harga')
                ->orderBy('id'),
        ]);

        $user = $request->user();
        $alreadyBid = $user && $user->isDeveloper()
            ? $project->bids->contains('developer_id', $user->id)
            : false;

        return view('projects.show', compact('project', 'alreadyBid'));
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        if (!$user || !$user->isKlien()) {
            abort(403, 'Anda tidak berhak mengakses halaman ini.');
        }

        return view('projects.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (!$user || !$user->isKlien()) {
            abort(403, 'Hanya klien yang dapat memasang proyek.');
        }

        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:200'],
            'deskripsi' => ['required', 'string', 'max:5000'],
            'kategori' => ['required', 'string', 'max:50'],
            'budget_min' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'budget_max' => ['required', 'integer', 'gte:budget_min', 'max:999999999999'],
            'batas_lelang' => ['required', 'date', 'after_or_equal:today'],
        ], [
            'judul.required' => 'Judul proyek wajib diisi.',
            'judul.max' => 'Judul maksimal 200 karakter.',
            'deskripsi.required' => 'Deskripsi proyek wajib diisi.',
            'deskripsi.max' => 'Deskripsi maksimal 5000 karakter.',
            'kategori.required' => 'Kategori wajib diisi.',
            'kategori.max' => 'Kategori maksimal 50 karakter.',
            'budget_min.required' => 'Budget minimum wajib diisi.',
            'budget_min.integer' => 'Budget minimum harus berupa angka bulat.',
            'budget_min.min' => 'Budget minimum tidak boleh negatif.',
            'budget_max.required' => 'Budget maksimum wajib diisi.',
            'budget_max.integer' => 'Budget maksimum harus berupa angka bulat.',
            'budget_max.gte' => 'Budget maksimum harus lebih besar atau sama dengan budget minimum.',
            'batas_lelang.required' => 'Batas lelang wajib diisi.',
            'batas_lelang.date' => 'Batas lelang harus berupa tanggal yang valid.',
            'batas_lelang.after_or_equal' => 'Batas lelang tidak boleh tanggal yang sudah lewat.',
        ]);

        Project::create([
            'client_id' => $user->id,
            'judul' => trim($validated['judul']),
            'deskripsi' => trim($validated['deskripsi']),
            'kategori' => trim($validated['kategori']),
            'budget_min' => (int) $validated['budget_min'],
            'budget_max' => (int) $validated['budget_max'],
            'batas_lelang' => $validated['batas_lelang'],
            'status' => 'terbuka',
        ]);

        return redirect()->route('projects.index')->with('ok', 'Proyek berhasil dipasang.');
    }

    public function dashboard(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            return redirect()->route('admin.index');
        }

        $myProjects = $user->projects()
            ->withCount('bids')
            ->orderByDesc('id')
            ->get();

        $myBids = $user->bids()
            ->with(['project.client'])
            ->orderByDesc('id')
            ->get();

        return view('dashboard', compact('user', 'myProjects', 'myBids'));
    }

    public function adminIndex(Request $request): View
    {
        $user = $request->user();
        if (!$user || !$user->isAdmin()) {
            abort(403, 'Anda tidak berhak mengakses halaman ini.');
        }

        $projects = Project::with(['client'])
            ->withCount('bids')
            ->orderByDesc('id')
            ->get();

        $users = User::orderBy('id')->get();

        return view('admin.index', compact('projects', 'users'));
    }

    public function updateStatus(Request $request, Project $project): RedirectResponse
    {
        $user = $request->user();
        if (!$user || !$user->isAdmin()) {
            abort(403, 'Anda tidak berhak mengakses halaman ini.');
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['terbuka', 'ditutup'])],
        ], [
            'status.in' => 'Status proyek tidak valid.',
        ]);

        $project->update(['status' => $validated['status']]);

        return redirect()->route('admin.index')->with('ok', 'Status proyek diperbarui.');
    }

    public function destroyProject(Request $request, Project $project): RedirectResponse
    {
        $user = $request->user();
        if (!$user || !$user->isAdmin()) {
            abort(403, 'Anda tidak berhak mengakses halaman ini.');
        }

        $project->delete();

        return redirect()->route('admin.index')->with('ok', 'Proyek dihapus.');
    }

    public function updateUserRole(Request $request, User $targetUser): RedirectResponse
    {
        $user = $request->user();
        if (!$user || !$user->isAdmin()) {
            abort(403, 'Anda tidak berhak mengakses halaman ini.');
        }

        if ((int) $targetUser->id === (int) $user->id) {
            return redirect()->route('admin.index')->with('err', 'Anda tidak dapat mengubah peran akun sendiri.');
        }

        $validated = $request->validate([
            'role' => ['required', Rule::in(['klien', 'developer', 'admin'])],
        ], [
            'role.in' => 'Peran tidak valid.',
        ]);

        $targetUser->update(['role' => $validated['role']]);

        return redirect()->route('admin.index')->with('ok', 'Peran pengguna diperbarui.');
    }

    public function destroyUser(Request $request, User $targetUser): RedirectResponse
    {
        $user = $request->user();
        if (!$user || !$user->isAdmin()) {
            abort(403, 'Anda tidak berhak mengakses halaman ini.');
        }

        if ((int) $targetUser->id === (int) $user->id) {
            return redirect()->route('admin.index')->with('err', 'Anda tidak dapat menghapus akun sendiri.');
        }

        $targetUser->delete();

        return redirect()->route('admin.index')->with('ok', 'Pengguna dihapus.');
    }
}
