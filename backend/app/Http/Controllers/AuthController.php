<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Teacher;
use App\Models\Student;
use App\Models\Role;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
            'role' => 'required|string|in:admin,teacher,student,staff'
        ]);

        $role = $request->role;
        $user = null;

        // Tanlangan rolga qarab mos jadvaldan izlaymiz
        if ($role === 'staff') {
            // Xodim: avval admin/xodimlar jadvali, keyin o'qituvchilar jadvalidan izlanadi
            $u = User::where('username', $request->username)->first();
            if ($u && Hash::check($request->password, $u->password)) {
                $user = $u; $role = 'admin';
            } else {
                $t = Teacher::where('username', $request->username)->first();
                if ($t && Hash::check($request->password, $t->password)) {
                    $user = $t; $role = 'teacher';
                }
            }
        } elseif ($role === 'admin') {
            $user = User::where('username', $request->username)->first();
        } elseif ($role === 'teacher') {
            $user = Teacher::where('username', $request->username)->first();
        } elseif ($role === 'student') {
            $user = Student::where('username', $request->username)->first();
        }

        // Agar foydalanuvchi topilmasa yoki parol noto'g'ri bo'lsa
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Login yoki parol xato!'], 401);
        }

        // Sanctum token yaratish
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Muvaffaqiyatli',
            'token' => $token,
            'role' => $role,
            'user' => $user,
            'permissions' => Role::permsFor($user),
            'is_owner' => Role::isOwner($user),
        ], 200);
    }

    // Joriy foydalanuvchi va uning ruxsatlari
    public function me(Request $request)
    {
        $u = $request->user();
        $kind = $u instanceof User ? ($u->is_owner ? 'owner' : 'staff') : ($u instanceof Teacher ? 'teacher' : 'student');
        return response()->json([
            'kind' => $kind,
            'is_owner' => Role::isOwner($u),
            'role_name' => $u instanceof User && $u->role ? $u->role->name : null,
            'permissions' => Role::permsFor($u),
            'user' => $u,
        ], 200);
    }

    // Fayl ichidagi mavjud login funksiyasining pastidan buni qo'shing:

    public function changePassword(Request $request)
    {
        $request->validate([
            'old_password' => 'required|string',
            'new_password' => 'required|string|min:3'
        ]);

        // Sanctum orqali kirib turgan joriy foydalanuvchini aniqlaymiz (O'quvchi yoki O'qituvchi)
        $user = $request->user(); 

        // Eski paroli to'g'riligini tekshiramiz
        if (!Hash::check($request->old_password, $user->password)) {
            return response()->json(['message' => 'Eski parol noto‘g‘ri!'], 422);
        }

        // Yangi parolni shifrlab saqlaymiz
        $user->password = Hash::make($request->new_password);
        $user->save();

        return response()->json(['message' => 'Parolingiz muvaffaqiyatli o‘zgartirildi!'], 200);
    }
}
