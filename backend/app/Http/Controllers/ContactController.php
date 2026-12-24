<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Membership;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    private function student(Request $request, int $center, int $member): Membership
    {
        $this->manager($request, $center);

        return Membership::where('center_id', $center)->where('role', 'student')->findOrFail($member);
    }

    public function index(Request $request, int $center, int $member)
    {
        return Contact::where('membership_id', $this->student($request, $center, $member)->id)->get();
    }

    public function store(Request $request, int $center, int $member)
    {
        $student = $this->student($request, $center, $member);
        $data = $request->validate(['name' => 'required|string|max:100', 'relation' => 'nullable|string|max:50', 'phone' => 'required|string|max:30']);

        return response()->json(Contact::create($data + ['membership_id' => $student->id]), 201);
    }

    public function destroy(Request $request, int $center, int $member, int $id)
    {
        Contact::where('membership_id', $this->student($request, $center, $member)->id)->findOrFail($id)->delete();

        return response()->json(['message' => "O'chirildi"]);
    }
}
