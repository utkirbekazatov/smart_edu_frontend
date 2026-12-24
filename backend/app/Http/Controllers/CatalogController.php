<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Course;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Filial, xona, kurs: bir xil CRUD, har doim o'z markazi ichida
class CatalogController extends Controller
{
    private const MODELS = ['branches' => Branch::class, 'rooms' => Room::class, 'courses' => Course::class];

    private function rules(string $type, int $center): array
    {
        return match ($type) {
            'branches' => ['name' => 'required|string|max:100', 'address' => 'nullable|string|max:200'],
            'rooms' => [
                'name' => 'required|string|max:100',
                'branch_id' => ['required', Rule::exists('branches', 'id')->where('center_id', $center)],
                'capacity' => 'nullable|integer|min:1|max:1000',
            ],
            'courses' => ['name' => 'required|string|max:100', 'description' => 'nullable|string|max:2000', 'price' => 'required|integer|min:0|max:1000000000'],
        };
    }

    public function index(Request $request, int $center, string $type)
    {
        $this->manager($request, $center);

        return self::MODELS[$type]::where('center_id', $center)->orderBy('name')->get();
    }

    public function store(Request $request, int $center, string $type)
    {
        $this->manager($request, $center);
        $data = $request->validate($this->rules($type, $center));

        return response()->json(self::MODELS[$type]::create($data + ['center_id' => $center]), 201);
    }

    public function update(Request $request, int $center, string $type, int $id)
    {
        $this->manager($request, $center);
        $row = self::MODELS[$type]::where('center_id', $center)->findOrFail($id);
        $row->update($request->validate($this->rules($type, $center)));

        return $row;
    }

    public function destroy(Request $request, int $center, string $type, int $id)
    {
        $this->manager($request, $center);
        $row = self::MODELS[$type]::where('center_id', $center)->findOrFail($id);
        abort_if($type === 'courses' && $row->groups()->exists(), 422, "Bu kursda guruhlar bor. Avval ularni o'chiring.");
        $row->delete();

        return response()->json(['message' => "O'chirildi"]);
    }
}
