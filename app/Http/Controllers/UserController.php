<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        Gate::authorize('users.manage');

        $users = User::withCount('payments')
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        $roles = UserRole::cases();

        return view('users.index', compact('users', 'roles'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = User::create($request->validated());

        return redirect()->route('users.index')
            ->with('success', "Akun {$user->name} ({$user->role->label()}) berhasil dibuat.");
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();

        if ($user->id === $request->user()?->id && $validated['role'] !== UserRole::OWNER->value) {
            return redirect()->route('users.index')
                ->with('error', 'Anda tidak dapat menurunkan role akun Owner yang sedang digunakan.');
        }

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()->route('users.index')
            ->with('success', "Akun {$user->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('users.manage');

        if ($user->id === $request->user()?->id) {
            return redirect()->route('users.index')
                ->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        if ($user->payments()->exists()) {
            return redirect()->route('users.index')
                ->with('error', "Akun {$user->name} memiliki riwayat pencatatan pembayaran sehingga tidak dapat dihapus.");
        }

        $userName = $user->name;
        $user->delete();

        return redirect()->route('users.index')
            ->with('success', "Akun {$userName} berhasil dihapus.");
    }
}
