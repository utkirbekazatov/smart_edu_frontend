<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    private function modelFor(string $role): string
    {
        return match ($role) {
            'student' => Student::class,
            'teacher' => Teacher::class,
            default => abort(404, "Noto'g'ri rol."),
        };
    }

    private function permFor(string $role, string $action): string
    {
        return $role === 'teacher' ? "teachers.{$action}" : "students.{$action}";
    }

    public function getUsers(Request $request)
    {
        $me = $request->user();
        $canTeachers = Role::can($me, 'teachers.view');
        $canStudents = Role::can($me, 'students.view');

        if (! $canTeachers && ! $canStudents) {
            return response()->json(['message' => "Ruxsat yo'q."], 403);
        }

        return response()->json([
            'teachers' => $canTeachers
                ? Teacher::with('role')->orderByDesc('id')->get()
                : [],
            'students' => $canStudents
                ? Student::orderByDesc('id')->get()
                : [],
        ]);
    }

    public function createUser(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100'],
            'role' => ['required', Rule::in(['student', 'teacher'])],
            'password' => ['nullable', 'string', 'min:3'],
            'email' => ['required', 'email', 'max:255'],
            'role_id' => ['nullable', 'integer', 'exists:roles,id'],
            'permissions' => ['nullable', 'array'],
        ], [
            'email.required' => 'Email manzilini kiriting.',
            'email.email' => "Email manzili noto'g'ri kiritildi.",
            'email.max' => "Email manzili 255 belgidan oshmasin.",
        ]);

        $role = $data['role'];
        $me = $request->user();

        if (! Role::can($me, $this->permFor($role, 'edit'))) {
            return response()->json(['message' => "Ruxsat yo'q."], 403);
        }

        $table = $role === 'teacher' ? 'teachers' : 'students';
        $request->validate([
            'username' => [Rule::unique($table, 'username')],
        ]);

        $email = strtolower(trim($data['email']));

        $payload = [
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $email,
            'password' => Hash::make($data['password'] ?: Str::random(32)),
        ];

        $inviteToken = null;
        if (empty($data['password'])) {
            $inviteToken = Str::random(48);
            $payload['invite_token'] = $inviteToken;
            $payload['invite_expires_at'] = now()->addHours(72);
        }

        if ($role === 'teacher' && Role::isOwner($me)) {
            $payload['role_id'] = $data['role_id'] ?? null;
            if (array_key_exists('permissions', $data)) {
                $payload['permissions'] = $data['permissions'] === null
                    ? null
                    : array_values(array_intersect(Role::ALL, $data['permissions']));
            }
        }

        $model = $this->modelFor($role);
        $user = $model::create($payload);
        if ($role === 'teacher') {
            $user->load('role');
        }

        $response = [
            'message' => 'Profil yaratildi.',
            'user' => $user,
        ];

        if ($inviteToken) {
            $frontend = rtrim((string) env('FRONTEND_URL', config('app.url')), '/');
            $response['invite'] = [
                'email' => $user->email,
                'invite_url' => "{$frontend}/invite/{$role}/{$inviteToken}",
                'mail_sent' => false,
                'mail_error' => "Avtomatik email yuborish uchun InviteController ulanishi kerak.",
            ];
        }

        return response()->json($response, 201);
    }

    public function updateUser(Request $request, string $role, int $id)
    {
        if (! in_array($role, ['student', 'teacher'], true)) {
            return response()->json(['message' => "Noto'g'ri rol."], 404);
        }

        $me = $request->user();
        if (! Role::can($me, $this->permFor($role, 'edit'))) {
            return response()->json(['message' => "Ruxsat yo'q."], 403);
        }

        $model = $this->modelFor($role);
        $table = $role === 'teacher' ? 'teachers' : 'students';
        $user = $model::findOrFail($id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', Rule::unique($table, 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['nullable', 'string', 'min:3'],
            'role_id' => ['nullable', 'integer', 'exists:roles,id'],
            'permissions' => ['nullable', 'array'],
        ], [
            'email.required' => 'Email manzilini kiriting.',
            'email.email' => "Email manzili noto'g'ri kiritildi.",
            'email.max' => "Email manzili 255 belgidan oshmasin.",
        ]);

        $user->name = $data['name'];
        $user->username = $data['username'];
        $user->email = strtolower(trim($data['email']));

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
            $user->invite_token = null;
            $user->invite_expires_at = null;
        }
        if ($role === 'teacher' && Role::isOwner($me)) {
            if (array_key_exists('role_id', $data)) {
                $user->role_id = $data['role_id'];
            }
            if (array_key_exists('permissions', $data)) {
                $user->permissions = $data['permissions'] === null
                    ? null
                    : array_values(array_intersect(Role::ALL, $data['permissions']));
            }
        }

        $user->save();
        if ($role === 'teacher') {
            $user->load('role');
        }

        return response()->json([
            'message' => "Ma'lumotlar yangilandi.",
            'user' => $user,
        ]);
    }

    public function deleteUser(Request $request, string $role, int $id)
    {
        if (! in_array($role, ['student', 'teacher'], true)) {
            return response()->json(['message' => "Noto'g'ri rol."], 404);
        }

        $me = $request->user();
        if (! Role::can($me, $this->permFor($role, 'edit'))) {
            return response()->json(['message' => "Ruxsat yo'q."], 403);
        }

        $model = $this->modelFor($role);
        $user = $model::findOrFail($id);
        $user->tokens()->delete();
        $user->delete();

        return response()->json(['message' => "Profil o'chirildi."]);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'id' => ['required', 'integer'],
            'role' => ['required', Rule::in(['student', 'teacher'])],
            'new_password' => ['required', 'string', 'min:3'],
        ]);

        $me = $request->user();
        if (! Role::can($me, $this->permFor($data['role'], 'edit'))) {
            return response()->json(['message' => "Ruxsat yo'q."], 403);
        }

        $model = $this->modelFor($data['role']);
        $user = $model::findOrFail($data['id']);
        $user->password = Hash::make($data['new_password']);
        $user->invite_token = null;
        $user->invite_expires_at = null;
        $user->save();
        $user->tokens()->delete();

        return response()->json(['message' => 'Parol yangilandi.']);
    }
}
