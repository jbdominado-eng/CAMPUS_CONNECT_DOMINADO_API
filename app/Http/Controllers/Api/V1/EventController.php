<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Traits\ApiResponseTrait;
use App\Models\Event;
use App\Models\EventRsvp;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EventController
{
    use ApiResponseTrait;

    public function index(Request $request): JsonResponse
    {
        $query = Event::with('organizer:id,name,role')
            ->withCount(['attendees as rsvp_count' => fn ($q) => $q->where('event_rsvps.status', 'confirmed')]);

        if ($request->has('category')) $query->byCategory($request->query('category'));
        if ($request->has('status')) $query->where('status', $request->query('status'));
        if ($request->boolean('free')) $query->free();

        $events = $query->orderBy('date')->get();
        $events->each(fn($e) => $e->append(['rsvp_count', 'seats_available', 'is_full']));

        return $this->successResponse($events, 'Events retrieved.');
    }

    public function show(string $id): JsonResponse
    {
        $event = Event::with('organizer:id,name,role')
            ->withCount(['attendees as rsvp_count' => fn ($q) => $q->where('event_rsvps.status', 'confirmed')])
            ->find($id);
        if (!$event) return $this->notFoundResponse('Event');

        $event->append(['rsvp_count', 'seats_available', 'is_full']);
        
        return $this->successResponse($event, 'Event retrieved.');
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'location' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'time_start' => ['required', 'date_format:H:i:s'],
            'time_end' => ['required', 'date_format:H:i:s', 'after:time_start'],
            'category' => ['required', 'string', 'max:100'],
            'capacity' => ['required', 'integer', 'min:1'],
            'is_free' => ['nullable', 'boolean'],
            'contact_email' => ['nullable', 'email'],
            'registration_deadline' => ['nullable', 'date', 'before_or_equal:date'],
        ]);

        if ($validated['time_end'] <= $validated['time_start']) {
            return $this->errorResponse('The time end field must be a time after time start.', 422, [
                'time_end' => ['The time end field must be a time after time start.'],
            ]);
        }

        $event = Event::create(array_merge($validated, [
            'user_id' => $request->user()->id,
            'status' => 'upcoming',
            'is_free' => $validated['is_free'] ?? true,
        ]));

        $event->load('organizer:id,name,role');
        $event->append(['rsvp_count', 'seats_available', 'is_full']);

        return $this->successResponse($event, 'Event created.', 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $event = Event::find($id);
        if (!$event) return $this->notFoundResponse('Event');

        $v = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
            'location' => 'sometimes|string|max:255',
            'date' => 'sometimes|date',
            'time_start' => 'sometimes|date_format:H:i:s',
            'time_end' => 'sometimes|date_format:H:i:s',
            'category' => 'sometimes|string|max:100',
            'capacity' => 'sometimes|integer|min:1',
            'status' => 'sometimes|in:upcoming,ongoing,past,cancelled',
            'is_free' => 'sometimes|boolean',
            'contact_email' => 'sometimes|nullable|email',
            'registration_deadline' => 'sometimes|nullable|date',
        ]);

        $effectiveStart = $v['time_start'] ?? $event->time_start;
        $effectiveEnd = $v['time_end'] ?? $event->time_end;
        if ($effectiveEnd <= $effectiveStart) {
            return $this->errorResponse('The time end field must be a time after time start.', 422, [
                'time_end' => ['The time end field must be a time after time start.'],
            ]);
        }

        $event->update($v);
        $event->load('organizer:id,name,role');
        $event->loadCount(['attendees as rsvp_count' => fn ($q) => $q->where('event_rsvps.status', 'confirmed')]);
        $event->append(['rsvp_count', 'seats_available', 'is_full']);

        return $this->successResponse($event, 'Event updated.');
    }

    public function destroy(string $id): JsonResponse
    {
        $event = Event::find($id);
        if (!$event) return $this->notFoundResponse('Event');

        $title = $event->title;
        $event->delete();

        return $this->successResponse(null, "\"{$title}\" deleted.");
    }

    public function rsvp(Request $request, string $id): JsonResponse
    {
        $user = $request->user();

        try {
            return DB::transaction(function () use ($id, $user) {
                $event = Event::lockForUpdate()->find($id);
                if (!$event) {
                    return $this->notFoundResponse('Event');
                }

                if ($event->status !== 'upcoming') {
                    return $this->errorResponse('RSVPs are only open for upcoming events.', 422);
                }

                // CHECK 1: Duplicate RSVP
                $existing = EventRsvp::where('user_id', $user->id)
                    ->where('event_id', $event->id)
                    ->first();
                if ($existing) {
                    return $this->errorResponse('You have already RSVPed to this event.', 409);
                }

                // CHECK 2: Registration Deadline
                if ($event->registration_deadline && now()->gt($event->registration_deadline->endOfDay())) {
                    return $this->errorResponse('Registration deadline has passed.', 422);
                }

                // CHECK 3: Capacity (computed inside transaction lock)
                $confirmedCount = EventRsvp::where('event_id', $event->id)
                    ->where('status', 'confirmed')
                    ->count();
                if ($confirmedCount >= $event->capacity) {
                    return $this->errorResponse('This event is fully booked.', 409);
                }

                $rsvp = EventRsvp::create([
                    'user_id' => $user->id,
                    'event_id' => $event->id,
                    'status' => 'confirmed',
                    'rsvp_at' => now(),
                ]);

                return $this->successResponse([
                    'rsvp_id' => $rsvp->id,
                    'event_id' => $event->id,
                    'event_title' => $event->title,
                    'event_date' => $event->date->toDateString(),
                    'event_location' => $event->location,
                    'user_name' => $user->name,
                    'status' => 'confirmed',
                    'rsvp_at' => $rsvp->rsvp_at->toDateTimeString(),
                ], "RSVP confirmed for {$event->title}.", 201);
            });
        } catch (QueryException $e) {
            if (in_array((string) $e->getCode(), ['23000', '23505'], true)) {
                return $this->errorResponse('You have already RSVPed to this event.', 409);
            }
            throw $e;
        }
    }
}