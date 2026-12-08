<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', ['users' => User::with('staff')->orderBy('role')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['account' => new User(['role' => 'receptionist', 'is_active' => true]), 'staff' => $this->freeStaff()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $user = User::create($data);
        AuditLog::record('create', $user, ['email' => $user->email, 'role' => $user->role]);

        return redirect()->route('admin.users.index')->with('success', "Account for {$user->name} created.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['account' => $user, 'staff' => $this->freeStaff($user)]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        // An owner cannot lock themselves out.
        if ($user->is(auth()->user())) {
            $data['role'] = User::ROLE_OWNER;
            $data['is_active'] = true;
        }
        $user->update($data);
        AuditLog::record('update', $user, ['role' => $user->role, 'is_active' => $user->is_active]);

        return redirect()->route('admin.users.index')->with('success', 'Account updated.');
    }

    private function freeStaff(?User $user = null)
    {
        return Staff::where('is_active', true)
            ->where(fn ($q) => $q->whereDoesntHave('user')->when($user?->staff_id, fn ($q, $id) => $q->orWhere('id', $id)))
            ->orderBy('name')->get();
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user)],
            'role' => ['required', Rule::in(['owner', 'receptionist', 'stylist'])],
            'staff_id' => ['nullable', 'required_if:role,stylist', 'exists:staff,id', Rule::unique('users')->ignore($user)],
            'password' => [$user ? 'nullable' : 'required', Password::min(8)],
        ], ['staff_id.required_if' => 'A stylist account must be linked to a staff profile.']);

        if ($data['role'] !== 'stylist') {
            $data['staff_id'] = null;
        }

        return $data + ['is_active' => $request->boolean('is_active')];
    }
}
