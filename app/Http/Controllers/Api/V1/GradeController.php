<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Traits\ApiResponseTrait;
use App\Models\Grade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GradeController
{
    use ApiResponseTrait;

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $schoolYear = $request->query('school_year');
        $semester = $request->query('semester');

        $grades = Grade::where('user_id', $user->id)
            ->forTerm(
                is_string($schoolYear) ? $schoolYear : null,
                is_string($semester) ? $semester : null
            )
            ->orderByDesc('school_year')
            ->orderBy('semester')
            ->orderBy('subject_code')
            ->get();

        $finalGrades = $grades->pluck('final_grade')->filter(fn ($g) => $g !== null);

        return $this->successResponse([
            'grades' => $grades,
            'summary' => [
                'total_subjects' => $grades->count(),
                'passed_count' => $grades->where('remarks', 'passed')->count(),
                'average_final_grade' => $finalGrades->isNotEmpty()
                    ? round((float) $finalGrades->avg(), 2)
                    : null,
            ],
        ], 'Grades retrieved successfully.');
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $grade = Grade::where('user_id', $request->user()->id)->find($id);
        if (!$grade) {
            return $this->notFoundResponse('Grade');
        }

        return $this->successResponse($grade, 'Grade retrieved successfully.');
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'subject_code' => ['required', 'string', 'max:20'],
            'subject_name' => ['required', 'string', 'max:255'],
            'midterm_grade' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'final_grade' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'remarks' => ['nullable', 'in:passed,failed,incomplete,withdrawn'],
            'semester' => ['required', 'string', 'max:50'],
            'school_year' => ['required', 'string', 'max:20'],
        ]);

        $grade = Grade::create($validated);

        return $this->createdResponse($grade, 'Grade recorded successfully.');
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $grade = Grade::find($id);
        if (!$grade) {
            return $this->notFoundResponse('Grade');
        }

        $validated = $request->validate([
            'subject_code' => ['sometimes', 'string', 'max:20'],
            'subject_name' => ['sometimes', 'string', 'max:255'],
            'midterm_grade' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100'],
            'final_grade' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100'],
            'remarks' => ['sometimes', 'nullable', 'in:passed,failed,incomplete,withdrawn'],
            'semester' => ['sometimes', 'string', 'max:50'],
            'school_year' => ['sometimes', 'string', 'max:20'],
        ]);

        $grade->update($validated);

        return $this->successResponse($grade->fresh(), 'Grade updated successfully.');
    }

    public function destroy(string $id): JsonResponse
    {
        $grade = Grade::find($id);
        if (!$grade) {
            return $this->notFoundResponse('Grade');
        }

        $grade->delete();

        return $this->successResponse(null, 'Grade deleted successfully.');
    }
}
