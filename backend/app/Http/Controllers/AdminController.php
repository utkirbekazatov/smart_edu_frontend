<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\Teacher;
use App\Models\Student;

class AdminController extends Controller
{
    // ... (createUser va getUsers funksiyalari o'z joyida qoladi)

    public function createUser(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255',
            'password' => 'required|string|min:3',
            'role' => 'required|string|in:teacher,student'
        ]);

        $role = $request->role;
        $username = $request->username;

        if ($role === 'teacher') {
            if (Teacher::where('username', $username)->exists()) {
                return response()->json(['message' => 'Bu login o‘qituvchilar bazasida mavjud!'], 422);
            }
            Teacher::create(['name' => $request->name, 'username' => $username, 'password' => Hash::make($request->password)]);
        } else {
            if (Student::where('username', $username)->exists()) {
                return response()->json(['message' => 'Bu login o‘quvchilar bazasida mavjud!'], 422);
            }
            Student::create(['name' => $request->name, 'username' => $username, 'password' => Hash::make($request->password)]);
        }
        return response()->json(['message' => 'Foydalanuvchi muvaffaqiyatli yaratildi!'], 201);
    }

    public function getUsers()
    {
        return response()->json(['teachers' => Teacher::all(), 'students' => Student::all()], 200);
    }

    // Foydalanuvchini tahrirlash (ism, login, ixtiyoriy yangi parol)
    public function updateUser(Request $request, $role, $id)
    {
        if (!in_array($role, ['teacher', 'student'], true)) {
            return response()->json(['message' => 'Noto‘g‘ri rol'], 422);
        }
        $model = $role === 'teacher' ? Teacher::class : Student::class;
        $user = $model::find($id);
        if (!$user) {
            return response()->json(['message' => 'Foydalanuvchi topilmadi!'], 404);
        }
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255',
            'password' => 'nullable|string|min:3',
        ]);
        if ($model::where('username', $data['username'])->where('id', '!=', $user->id)->exists()) {
            return response()->json(['message' => 'Bu login band!'], 422);
        }
        $user->name = $data['name'];
        $user->username = $data['username'];
        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        $user->save();
        return response()->json($user, 200);
    }

    public function deleteUser($role, $id)
    {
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
