<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        return view('staf.users.index', ['users' => User::orderBy('role')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('staf.users.form', ['u' => new User(['role' => 'staf', 'aktif' => true])]);
    }

    public function store(Request $request)
    {
        User::create($this->validasi($request));

        return redirect()->route('users.index')->with('ok', 'Pengguna ditambahkan.');
    }

    public function edit(User $user)
    {
        return view('staf.users.form', ['u' => $user]);
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validasi($request, $user);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        if ($user->id === auth()->id()) {
            unset($data['aktif'], $data['role']); // jangan sampai mengunci diri sendiri
        }
        $user->update($data);

        return redirect()->route('users.index')->with('ok', 'Pengguna diperbarui.');
    }

    private function validasi(Request $request, ?User $u = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'username' => ['required', 'alpha_dash', 'max:50', Rule::unique('users')->ignore($u?->id)],
            'no_hp' => 'nullable|string|max:20',
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => [$u ? 'nullable' : 'required', 'string', 'min:6'],
        ], [], ['name' => 'nama']);
        $data['aktif'] = $request->boolean('aktif');

        return $data;
    }
}
