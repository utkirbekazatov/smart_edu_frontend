<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\Teacher;
use App\Models\Student;
use App\Models\Role;

class AdminController extends Controller
{
    // ... (createUser va getUsers funksiyalari o'z joyida qoladi)

    public function createUser(Request $request)
    {
        if ($d = $this->deny($request, $request->input('role') === 'teacher' ? 'teachers.edit' : 'students.edit')) return $d;
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255',
            'password' => 'nullable|string|min:3',
            'email' => 'nullable|email',
            'role' => 'required|string|in:teacher,student'
        ]);
        if (empty($request->password) && empty($request->email)) {
            return response()->json(['message' => 'Email yoki parol kiriting'], 422);
        }
        $pwd = !empty($request->password) ? $request->password : \Illuminate\Support\Str::random(40);

        $role = $request->role;
        $username = $request->username;

        if ($role === 'teacher') {
            if (Teacher::where('username', $username)->exists()) {
                return response()->json(['message' => 'Bu login o‘qituvchilar bazasida mavjud!'], 422);
            }
            $created = Teacher::create(['name' => $request->name, 'username' => $username, 'email' => $request->email, 'password' => Hash::make($pwd), 'role_id' => Role::isOwner($request->user()) ? ($request->input('role_id') ?: null) : null]);
        } else {
            if (Student::where('username', $username)->exists()) {
                return response()->json(['message' => 'Bu login o‘quvchilar bazasida mavjud!'], 422);
            }
            $created = Student::create(['name' => $request->name, 'username' => $username, 'email' => $request->email, 'password' => Hash::make($pwd)]);
        }
        $invite = empty($request->password) ? InviteController::issue($created, $role, $request) : null;
        return response()->json(['message' => 'Foydalanuvchi muvaffaqiyatli yaratildi!', 'invite' => $invite], 201);
    }

    public function getUsers(Request $request)
    {
        $u = $request->user();
        $teachers = Role::can($u, 'teachers.view') ? Teacher::with('role:id,name,permissions')->get() : [];
        if (!Role::can($u, 'students.view')) {
            $students = [];
        } elseif ($u instanceof Teacher) {
            // O'qituvchi faqat o'z guruhlaridagi o'quvchilarni ko'radi
            $students = Student::whereHas('groups', function ($q) use ($u) { $q->where('teacher_id', $u->id); })->get();
        } else {
            $students = Student::all();
        }
        return response()->json(['teachers' => $teachers, 'students' => $students], 200);
    }

    // Foydalanuvchini tahrirlash (ism, login, ixtiyoriy yangi parol)
    public function updateUser(Request $request, $role, $id)
    {
        if (!in_array($role, ['teacher', 'student'], true)) {
            return response()->json(['message' => 'Noto‘g‘ri rol'], 422);
        }
        if ($d = $this->deny($request, $role . 's.edit')) return $d;
        $model = $role === 'teacher' ? Teacher::class : Student::class;
        $user = $model::find($id);
        if (!$user) {
            return response()->json(['message' => 'Foydalanuvchi topilmadi!'], 404);
        }
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255',
            'password' => 'nullable|string|min:3',
            'role_id' => 'nullable|integer|exists:roles,id',
            'permissions' => 'nullable|array',
            'email' => 'nullable|email',
        ]);
        if (array_key_exists('email', $data)) {
            $user->email = $data['email'];
        }
        if ($model::where('username', $data['username'])->where('id', '!=', $user->id)->exists()) {
            return response()->json(['message' => 'Bu login band!'], 422);
        }
        $user->name = $data['name'];
        $user->username = $data['username'];
        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        // Faqat owner o'qituvchiga rol (ruxsatlar) bera oladi
        if ($role === 'teacher' && Role::isOwner($request->user())) {
            $user->role_id = $data['role_id'] ?? null;
            $user->permissions = isset($data['permissions']) ? array_values(array_intersect(Role::ALL, $data['permissions'])) : null;
        }
        $user->save();
        return response()->json($user, 200);
    }

    public function deleteUser(Request $request, $role, $id)
    {
        if ($d = $this->deny($request, $role . 's.edit')) return $d;
        if ($role === 'teacher') { Teacher::destroy($id); } 
        elseif ($role === 'student') { Student::destroy($id); }
        return response()->json(['message' => 'Muvaffaqiyatli o‘chirildi!'], 200);
    }


    // YANGI QO'SHILGAN FUNKSIYA: Admin tomonidan parolni majburiy yangilash
    public function resetPassword(Request $request)
    {
        $request->validate([
            'id' => 'required|integer',
            'role' => 'required|string|in:teacher,student',
            'new_password' => 'required|string|min:3'
        ]);

        if ($d = $this->deny($request, $request->role . 's.edit')) return $d;

        if ($request->role === 'teacher') {
            $user = Teacher::find($request->id);
        } else {
            $user = Student::find($request->id);
        }

        if (!$user) {
            return response()->json(['message' => 'Foydalanuvchi topilmadi!'], 404);
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return response()->json(['message' => 'Parol muvaffaqiyatli yangilandi!'], 200);
    }
}
