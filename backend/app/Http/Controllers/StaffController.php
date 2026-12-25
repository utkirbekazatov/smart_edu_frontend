<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Models\Role;
use App\Models\User;
use App\Services\AuthLinks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

// Xodimlar va rollar: faqat owner
class StaffController extends Controller
{
    private function center(Request $request): int
    {
        $m = self::primary($request->user());
        abort_unless($m?->role === 'owner', 403, 'Bu amal faqat egasi (owner) uchun');

        return $m->center_id;
    }

    private function row(Membership $m): array
    {
        return [
            'id' => $m->id, 'name' => $m->user->name, 'email' => $m->user->email, 'username' => Str::before($m->user->email, '@'),
            'is_owner' => $m->role === 'owner', 'role_id' => $m->role_id, 'permissions' => $m->permissions,
            'role' => $m->customRole, 'invite_pending' => ! $m->user->password,
        ];
    }

    public function roles(Request $request)
    {
        $center = $this->center($request);
        $counts = Membership::where('center_id', $center)->whereNotNull('role_id')->selectRaw('role_id, count(*) as n')->groupBy('role_id')->pluck('n', 'role_id');

        return ['roles' => Role::where('center_id', $center)->orderBy('id')->get()->each(fn ($r) => $r->users_count = (int) ($counts[$r->id] ?? 0)), 'all' => Role::ALL];
    }

    private function roleData(Request $request): array
    {
        $data = $request->validate(['name' => 'required|string|max:100', 'permissions' => 'array']);

        return ['name' => $data['name'], 'permissions' => Role::clean($data['permissions'] ?? [])];
    }

    public function createRole(Request $request)
    {
        $center = $this->center($request);

        return response()->json(Role::create($this->roleData($request) + ['center_id' => $center]), 201);
    }

    public function updateRole(Request $request, int $id)
    {
        $role = Role::where('center_id', $this->center($request))->findOrFail($id);
        $role->update($this->roleData($request));

        return $role;
    }

    public function deleteRole(Request $request, int $id)
    {
        $role = Role::where('center_id', $this->center($request))->findOrFail($id);
        abort_if(Membership::where('role_id', $role->id)->exists(), 422, "Bu rolda xodimlar bor. Avval ularni boshqa rolga o'tkazing.");
        $role->delete();

        return ['message' => "Rol o'chirildi"];
    }

    public function staff(Request $request)
    {
        return Membership::with(['user', 'customRole:id,name,permissions'])->where('center_id', $this->center($request))
            ->whereIn('role', ['owner', 'admin'])->orderBy('id')->get()->map(fn ($m) => $this->row($m));
    }

    private function data(Request $request, int $center): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'role_id' => ['required', Rule::exists('roles', 'id')->where('center_id', $center)],
            'permissions' => 'nullable|array',
        ]);
    }

    public function create(Request $request, AuthLinks $links)
    {
        $center = $this->center($request);
        $data = $this->data($request, $center);

        [$user, $m] = DB::transaction(function () use ($data, $center) {
            $user = User::firstOrCreate(['email' => Str::lower($data['email'])], ['name' => $data['name']]);
            abort_if($user->memberships()->where('center_id', $center)->exists(), 422, 'Bu email markazda allaqachon bor');

            return [$user, Membership::create([
                'center_id' => $center, 'user_id' => $user->id, 'role' => 'admin', 'role_id' => $data['role_id'],
                'permissions' => isset($data['permissions']) ? Role::clean($data['permissions']) : null,
            ])];
        });
        $sent = $user->password ? null : $links->send($user, 'invite');

        return response()->json(['id' => $m->id, 'mail_sent' => $sent], 201);
    }

    public function update(Request $request, int $id)
    {
        $center = $this->center($request);
        $m = Membership::where('center_id', $center)->where('role', 'admin')->findOrFail($id);
        $data = $this->data($request, $center);
        // Ism va email egasiniki: faqat ruxsatlar o'zgaradi
        $m->update(['role_id' => $data['role_id'], 'permissions' => isset($data['permissions']) ? Role::clean($data['permissions']) : null]);

        return $this->row($m->load('user', 'customRole'));
    }

    public function delete(Request $request, int $id)
    {
        Membership::where('center_id', $this->center($request))->where('role', 'admin')->findOrFail($id)->delete();

        return ['message' => "Xodim o'chirildi"];
    }
}
