<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Course;
use App\Models\Group;

class EducationController extends Controller
{
    // Barcha kurslarni ko'rish
    public function getCourses() {
        return response()->json(Course::all(), 200);
    }

    // Yangi kurs qo'shish (Faqat Super-Admin uchun)
    public function createCourse(Request $request) {
        $data = $request->validate([
            'name' => 'required|string',
            'description' => 'nullable|string',
            'price' => 'required|integer',
        ]);
        return response()->json(Course::create($data), 201);
    }

    // Guruh yaratish (Reception Admin uchun)
    public function createGroup(Request $request) {
        $data = $request->validate([
            'name' => 'required|string',
            'course_id' => 'required|exists:courses,id',
            'teacher_id' => 'required|exists:teachers,id',
            'days' => 'required|string',
            'start_time' => 'required',
        ]);
        return response()->json(Group::create($data), 201);
    }

    // Guruhlarni o'qituvchi va kurs nomi bilan birga ko'rish
    public function getGroups() {
        return response()->json(Group::with(['course', 'teacher'])->get(), 200);
    }
}