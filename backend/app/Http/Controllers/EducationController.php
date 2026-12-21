<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Course;
use App\Models\Group;
use App\Models\Role;
use App\Models\Teacher;

class EducationController extends Controller
{
    // Barcha kurslarni ko'rish
    public function getCourses() {
        return response()->json(Course::all(), 200);
    }

    // Yangi kurs qo'shish (Faqat Super-Admin uchun)
    public function createCourse(Request $request) {
        if ($d = $this->deny($request, 'courses.edit')) return $d;
        $data = $request->validate([
            'name' => 'required|string',
            'description' => 'nullable|string',
            'price' => 'required|integer',
        ]);
        return response()->json(Course::create($data), 201);
    }

    // Guruh yaratish (Reception Admin uchun)
    public function createGroup(Request $request) {
        if ($d = $this->deny($request, 'groups.edit')) return $d;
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
        $u = $request->user();
        $hasPivot = \Illuminate\Support\Facades\Schema::hasTable('group_student');
        $query = Group::with(['course', 'teacher']);
        if ($hasPivot) {
            $query->withCount('students');
        }
        if ($u instanceof Teacher) {
            // O'qituvchi faqat o'z guruhlarini ko'radi
            $query->where('teacher_id', $u->id);
            if ($hasPivot) {
                $query->with('students:id,name,username');
            }
        } elseif ($hasPivot && Role::can($u, 'groups.view')) {
            $query->with('students:id,name,username');
        }
        return response()->json($query->get(), 200);
    }

    // Guruh o'quvchilarini belgilash (to'liq ro'yxat yuboriladi)
    public function setGroupStudents(Request $request, $id) {
        if ($d = $this->deny($request, 'groups.edit')) return $d;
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
        if ($d = $this->deny($request, 'courses.edit')) return $d;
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
    public function deleteCourse(Request $request, $id) {
        if ($d = $this->deny($request, 'courses.edit')) return $d;
        Course::findOrFail($id)->delete();
        return response()->json(['message' => 'Kurs o‘chirildi'], 200);
    }

    // Guruhni tahrirlash
    public function updateGroup(Request $request, $id) {
        if ($d = $this->deny($request, 'groups.edit')) return $d;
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
    public function deleteGroup(Request $request, $id) {
        if ($d = $this->deny($request, 'groups.edit')) return $d;
        Group::findOrFail($id)->delete();
        return response()->json(['message' => 'Guruh o‘chirildi'], 200);
    }
}
