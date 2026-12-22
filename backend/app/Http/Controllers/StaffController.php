<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\Role;
use App\Models\User;

class StaffController extends Controller
{
    private function cleanPerms(array $perms): array
    {
        $perms = array_values(array_intersect(Role::ALL, $perms));
        // "tahrirlash" ruxsati "ko'rish"ni ham o'z ichiga oladi
        foreach ($perms as $p) {
            if (str_ends_with($p, '.edit')) {
                $perms[] = str_replace('.edit', '.view', $p);
            }
        }
        return array_values(array_unique($perms));
    }

    // ---------- Rollar ----------
    public function roles(Request $request)
    {
        if ($d = $this->denyOwner($request)) return $d;
        $roles = Role::withCount(['users', 'teachers'])->get()->each(function ($r) { $r->users_count = $r->users_count + $r->teachers_count; });
        return response()->json(['roles' => $roles, 'all' => Role::ALL], 200);
    }

    public function createRole(Request $request)
    {
        if ($d = $this->denyOwner($request)) return $d;
        $data = $request->validate(['name' => 'required|string|max:100', 'permissions' => 'array']);
        $role = Role::create(['name' => $data['name'], 'permissions' => $this->cleanPerms($data['permissions'] ?? [])]);
        return response()->json($role, 201);
    }

    public function updateRole(Request $request, $id)
    {
        if ($d = $this->denyOwner($request)) return $d;
        $role = Role::findOrFail($id);
        $data = $request->validate(['name' => 'required|string|max:100', 'permissions' => 'array']);
        $role->update(['name' => $data['name'], 'permissions' => $this->cleanPerms($data['permissions'] ?? [])]);
        return response()->json($role, 200);
    }

    public function deleteRole(Request $request, $id)
    {
        if ($d = $this->denyOwner($request)) return $d;
        $role = Role::findOrFail($id);
        if ($role->users()->count() + $role->teachers()->count() > 0) {
            return response()->json(['message' => "Bu rolda xodimlar bor. Avval ularni boshqa rolga o'tkazing."], 422);
        }
        $role->delete();
        return response()->json(['message' => "Rol o'chirildi"], 200);
    }

    // ---------- Xodimlar ----------
    public function staff(Request $request)
    {
        if ($d = $this->denyOwner($request)) return $d;
        return response()->json(User::with('role:id,name,permissions')->orderBy('id')->get(), 200);
    }

    public function createStaff(Request $request)
    {
        if ($d = $this->denyOwner($request)) return $d;
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255',
            'password' => 'nullable|string|min:3',
            'email' => 'required|email|max:255',
            'role_id' => 'required|integer|exists:roles,id',
            'permissions' => 'nullable|array',
        ], [
            'email.required' => 'Email manzilini kiriting.',
            'email.email' => "Email manzili noto'g'ri kiritildi.",
            'email.max' => "Email manzili 255 belgidan oshmasin.",
        ]);
        if (User::where('username', $data['username'])->exists()) {
            return response()->json(['message' => 'Bu login band!'], 422);
        }
        $u = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'password' => Hash::make(!empty($data['password']) ? $data['password'] : \Illuminate\Support\Str::random(40)),
            'email' => strtolower(trim($data['email'])),
            'role_id' => $data['role_id'],
            'permissions' => array_key_exists('permissions', $data) && $data['permissions'] !== null ? $this->cleanPerms($data['permissions']) : null,
            'is_owner' => false,
        ]);
        $invite = empty($data['password']) ? InviteController::issue($u, 'staff', $request) : null;
        return response()->json(['user' => $u->load('role:id,name'), 'invite' => $invite], 201);
    }

    public function updateStaff(Request $request, $id)
    {
        if ($d = $this->denyOwner($request)) return $d;
        $u = User::findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255',
            'password' => 'nullable|string|min:3',
            'email' => 'required|email|max:255',
            'role_id' => 'nullable|integer|exists:roles,id',
            'permissions' => 'nullable|array',
        ], [
            'email.required' => 'Email manzilini kiriting.',
            'email.email' => "Email manzili noto'g'ri kiritildi.",
            'email.max' => "Email manzili 255 belgidan oshmasin.",
        ]);
        if (User::where('username', $data['username'])->where('id', '!=', $u->id)->exists()) {
            return response()->json(['message' => 'Bu login band!'], 422);
        }
        $u->name = $data['name'];
        $u->username = $data['username'];
        $u->email = strtolower(trim($data['email']));
        if (!$u->is_owner) {
            $u->role_id = $data['role_id'] ?? null;
            $u->permissions = isset($data['permissions']) ? $this->cleanPerms($data['permissions']) : null;
        }
        if (!empty($data['password'])) {
            $u->password = Hash::make($data['password']);
        }
        $u->save();
        return response()->json($u->load('role:id,name'), 200);
    }

    public function deleteStaff(Request $request, $id)
    {
        if ($d = $this->denyOwner($request)) return $d;
        $u = User::findOrFail($id);
        if ($u->is_owner) {
            return response()->json(['message' => "Egasini (owner) o'chirib bo'lmaydi"], 422);
        }
        $u->tokens()->delete();
        $u->delete();
        return response()->json(['message' => "Xodim o'chirildi"], 200);
    }
}
