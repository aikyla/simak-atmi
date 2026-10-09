<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    private const ROLES = ['Admin', 'Staff Finance', 'Kepala Bagian'];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $users = User::query()
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('nama', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('peran', 'like', "%{$search}%");
                });
            })
            ->orderBy('nama')
            ->paginate(12)
            ->withQueryString();

        return view('users.index', compact('users', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'sandi' => ['required', 'string', 'min:8', 'max:255'],
            'peran' => ['required', Rule::in(self::ROLES)],
        ]);
        $data['sandi'] = Hash::make($data['sandi']);

        $user = User::create($data);

    ActivityLog::create([
        'id_user' => Auth::id(),
        'tipe_aktivitas' => 'create',
        'deskripsi' => "Menambahkan pengguna {$user->nama} dengan peran {$user->peran}.",
        'ip_address' => $request->ip(),
    ]);

        return redirect()->route('users.index')->with('status', 'Pengguna berhasil ditambahkan.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user->getKey(), $user->getKeyName())],
            'sandi' => ['nullable', 'string', 'min:8', 'max:255'],
            'peran' => ['required', Rule::in(self::ROLES)],
        ]);

        $previousName = $user->nama;
        $previousRole = $user->peran;

        DB::transaction(function () use ($user, &$data) {
            $admins = User::query()->where('peran', 'Admin')->lockForUpdate()->get();
            $currentUser = User::query()->findOrFail($user->getKey());

            if ($currentUser->peran === 'Admin' && $data['peran'] !== 'Admin' && $admins->count() <= 1) {
                throw ValidationException::withMessages([
                    'peran' => 'Admin terakhir tidak dapat diubah perannya.',
                ]);
            }

            if ($currentUser->is(Auth::user()) && $data['peran'] !== 'Admin') {
                throw ValidationException::withMessages([
                    'peran' => 'Peran akun yang sedang digunakan tidak dapat diubah.',
                ]);
            }

            if (empty($data['sandi'])) {
                unset($data['sandi']);
            } else {
                $data['sandi'] = Hash::make($data['sandi']);
            }

            $currentUser->update($data);
        });

        $user->refresh();
        $changes = [];
        if ($previousName !== $user->nama) {
            $changes[] = "nama dari {$previousName} menjadi {$user->nama}";
        }
        if ($previousRole !== $user->peran) {
            $changes[] = "peran dari {$previousRole} menjadi {$user->peran}";
        }

        ActivityLog::create([
            'id_user' => Auth::id(),
            'tipe_aktivitas' => 'update',
            'deskripsi' => $changes === []
                ? "Memperbarui data pengguna {$user->nama}."
                : "Memperbarui pengguna {$user->nama}: ".implode(' dan ', $changes).'.',
            'ip_address' => $request->ip(),
        ]);
        return redirect()->route('users.index')->with('status', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is(Auth::user())) {
            throw ValidationException::withMessages([
                'user' => 'Akun yang sedang digunakan tidak dapat dihapus.',
            ]);
        }

        $deletedName = $user->nama;
        $deletedRole = $user->peran;

        DB::transaction(function () use ($user) {
            $admins = User::query()->where('peran', 'Admin')->lockForUpdate()->get();
            $currentUser = User::query()->findOrFail($user->getKey());

            if ($currentUser->peran === 'Admin' && $admins->count() <= 1) {
                throw ValidationException::withMessages([
                    'user' => 'Admin terakhir tidak dapat dihapus.',
                ]);
            }

            $currentUser->delete();
        });

        ActivityLog::create([
            'id_user' => Auth::id(),
            'tipe_aktivitas' => 'delete',
            'deskripsi' => "Menghapus pengguna {$deletedName} dengan peran {$deletedRole}.",
            'ip_address' => $request->ip(),
        ]);
        return redirect()->route('users.index')->with('status', 'Pengguna berhasil dihapus.');
    }
}
