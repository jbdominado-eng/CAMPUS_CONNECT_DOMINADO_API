<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Traits\ApiResponseTrait;
use App\Models\Schedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleController
{
    use ApiResponseTrait;

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $schoolYear = (string) $request->query('school_year', config('app.current_school_year', '2025-2026'));
        $semester = (string) $request->query('semester', config('app.current_semester', '1st'));

        $query = Schedule::where('user_id', $user->id)->currentSemester($schoolYear, $semester);

        if ($request->has('day')) {
            $query->forDay(ucfirst(strtolower((string) $request->query('day'))));
        }

        $schedules = $query
            ->orderByRaw("CASE day WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6 WHEN 'Sunday' THEN 7 ELSE 8 END")
            ->orderBy('start_time')
            ->get();

        $grouped = $schedules->groupBy('day');
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

        $weekly = collect($days)->map(fn ($d) => [
            'day' => $d,
            'classes' => $grouped->get($d, collect())->values(),
        ]);

        $unique = $schedules->unique('course_code');

        return $this->successResponse([
            'student' => ['id' => $user->id, 'name' => $user->name, 'student_id' => $user->student_id],
            'weekly_schedule' => $weekly,
            'summary' => [
                'total_subjects' => $unique->count(),
                'total_units' => $unique->sum('units'),
                'school_year' => $schoolYear,
                'semester' => $semester,
            ],
        ], 'Schedule retrieved.');
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'course_code' => ['required', 'string', 'max:50'],
            'subject_name' => ['required', 'string', 'max:255'],
            'room' => ['required', 'string', 'max:100'],
            'day' => ['required', 'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday'],
            'start_time' => ['required', 'date_format:H:i:s'],
            'end_time' => ['required', 'date_format:H:i:s', 'after:start_time'],
            'units' => ['nullable', 'integer', 'min:0', 'max:12'],
            'school_year' => ['nullable', 'string', 'max:20'],
            'semester' => ['nullable', 'string', 'max:20'],
            'instructor' => ['nullable', 'string', 'max:255'],
        ]);

        $schedule = Schedule::create([
            'user_id' => $validated['user_id'],
            'course_code' => $validated['course_code'],
            'subject_name' => $validated['subject_name'],
            'room' => $validated['room'],
            'day' => $validated['day'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'units' => $validated['units'] ?? 0,
            'school_year' => $validated['school_year'] ?? config('app.current_school_year', '2025-2026'),
            'semester' => $validated['semester'] ?? config('app.current_semester', '1st'),
            'instructor' => $validated['instructor'] ?? null,
        ]);

        return $this->createdResponse($schedule, 'Schedule entry created.');
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $schedule = Schedule::find($id);
        if (!$schedule) {
            return $this->notFoundResponse('Schedule');
        }

        $validated = $request->validate([
            'course_code' => ['sometimes', 'string', 'max:50'],
            'subject_name' => ['sometimes', 'string', 'max:255'],
            'room' => ['sometimes', 'string', 'max:100'],
            'day' => ['sometimes', 'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday'],
            'start_time' => ['sometimes', 'date_format:H:i:s'],
            'end_time' => ['sometimes', 'date_format:H:i:s'],
            'units' => ['sometimes', 'integer', 'min:0', 'max:12'],
            'school_year' => ['sometimes', 'string', 'max:20'],
            'semester' => ['sometimes', 'string', 'max:20'],
            'instructor' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $effectiveStart = $validated['start_time'] ?? $schedule->start_time;
        $effectiveEnd = $validated['end_time'] ?? $schedule->end_time;
        if ($effectiveEnd <= $effectiveStart) {
            return $this->errorResponse('The end time field must be a time after start time.', 422, [
                'end_time' => ['The end time field must be a time after start time.'],
            ]);
        }

        $schedule->update($validated);

        return $this->successResponse($schedule->fresh(), 'Schedule entry updated.');
    }

    public function destroy(string $id): JsonResponse
    {
        $schedule = Schedule::find($id);
        if (!$schedule) {
            return $this->notFoundResponse('Schedule');
        }

        $schedule->delete();

        return $this->successResponse(null, 'Schedule entry deleted.');
    }
}
