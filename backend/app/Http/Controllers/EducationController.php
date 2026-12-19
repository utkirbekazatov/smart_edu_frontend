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
    public function getGroups(Request $request) {
        $query = Group::with(['course', 'teacher'])->withCount('students');
        // O'quvchilar ro'yxatini faqat administrator ko'radi
        if ($request->user() instanceof \App\Models\User) {
            $query->with('students:id,name,username');
        }
        return response()->json($query->get(), 200);
    }

    // Guruh o'quvchilarini belgilash (to'liq ro'yxat yuboriladi)
    public function setGroupStudents(Request $request, $id) {
        $group = Group::findOrFail($id);
        $data = $request->validate([
            'student_ids' => 'present|array',
            'student_ids.*' => 'integer|exists:students,id',
        ]);
        $group->students()->sync($data['student_ids']);
        return response()->json($group->load(['course', 'teacher', 'students:id,name,username'])->loadCount('students'), 200);
    }

    // Kursni tahrirlash
    public function updateCourse(Request $request, $id) {
        $course = Course::findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string',
            'description' => 'nullable|string',
            'price' => 'required|integer',
        ]);
        $course->update($data);
        return response()->json($course, 200);
    }

    // Kursni o'chirish (unga tegishli guruhlar ham o'chadi)
    public function deleteCourse($id) {
        Course::findOrFail($id)->delete();
        return response()->json(['message' => 'Kurs o‘chirildi'], 200);
    }

    // Guruhni tahrirlash
    public function updateGroup(Request $request, $id) {
        $group = Group::findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string',
            'course_id' => 'required|exists:courses,id',
            'teacher_id' => 'required|exists:teachers,id',
            'days' => 'required|string',
            'start_time' => 'required',
        ]);
        $group->update($data);
        return response()->json($group->load(['course', 'teacher']), 200);
    }

    // Guruhni o'chirish
    public function deleteGroup($id) {
        Group::findOrFail($id)->delete();
        return response()->json(['message' => 'Guruh o‘chirildi'], 200);
    }
}
