<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StudentRequest;
use App\Http\Resources\StudentResource;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class StudentController extends Controller
{
    /**
     * GET /api/students?page=1&per_page=10&search=john
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->input('per_page', 10), 50)); // clamp 1..50
        $search = $request->input('search');
        $escapedSearch = is_string($search) && $search !== ''
            ? addcslashes($search, '%_\\')
            : null;
        $likeOperator = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $students = Student::query()
            ->when($escapedSearch, fn ($q) =>
                $q->where(fn ($inner) =>
                    $inner->where('name', $likeOperator, "%{$escapedSearch}%")
                        ->orWhere('email', $likeOperator, "%{$escapedSearch}%")
                        ->orWhere('course', $likeOperator, "%{$escapedSearch}%")
                        ->orWhere('student_number', $likeOperator, "%{$escapedSearch}%")
                )
            )
            ->latest()
            ->paginate($perPage);

        $responseData = StudentResource::collection($students)->response()->getData(true);
        $responseData['total'] = $students->total();
        $responseData['last_page'] = $students->lastPage();

        return response()->json($responseData);
    }

    /**
     * POST /api/students
     */
    public function store(StudentRequest $request): JsonResponse
    {
        $student = Student::create($request->validated());

        return response()->json(['data' => new StudentResource($student)], 201);
    }

    /**
     * GET /api/students/{id}
     */
    public function show(Request $request, Student $student): JsonResponse
    {
        $user = $request->user();
        $isOwnRecord = $user && (
            $student->email === $user->email ||
            ($user->student_id !== null && $user->student_id !== '' && $student->student_number === $user->student_id)
        );

        if (!$user || (!$user->isStaff() && !$isOwnRecord)) {
            return response()->json([
                'success' => false,
                'message' => 'Faculty or administrator access required.',
            ], 403);
        }

        return response()->json(new StudentResource($student));
    }

    /**
     * PUT /api/students/{id}
     */
    public function update(StudentRequest $request, Student $student): JsonResponse
    {
        $student->update($request->validated());

        return response()->json(['data' => new StudentResource($student)]);
    }

    /**
     * DELETE /api/students/{id}
     */
    public function destroy(Student $student): JsonResponse
    {
        $student->delete();

        return response()->json(null, 204);
    }
}

