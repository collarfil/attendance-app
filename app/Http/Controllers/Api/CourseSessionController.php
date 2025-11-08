<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CourseSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http; // For future portal integration

class CourseSessionController extends Controller
{
    public function index(Request $request)
    {
        $query = CourseSession::withCount(['attendance as present_count' => function($q) {
            $q->where('is_present', true);
        }]);

        if ($request->filled('course_code')) {
            $query->where('course_code', 'like', '%' . $request->course_code . '%');
        }

        if ($request->filled('date')) {
            $query->whereDate('start_time', $request->date);
        }

        $sessions = $query->orderBy('start_time', 'desc')->paginate(20);

        return response()->json([
            'sessions' => $sessions,
            'available_courses' => $this->getAvailableCourses()
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'course_code' => 'required|string|max:50',
            'start_time' => 'required|date',
            'end_time' => 'required|date|after:start_time',
            'authorized_devices' => 'nullable|array',
            'authorized_devices.*' => 'string|max:255',
        ]);

        // For development: Create session without strict validation
        $availableCourses = $this->getAvailableCourses();
        if (!in_array($data['course_code'], $availableCourses)) {
            // Still allow creation but log it
            \Log::info("Creating session with non-standard course code: {$data['course_code']}");
        }

        // Ensure authorized_devices is stored as JSON
        if (isset($data['authorized_devices'])) {
            $data['authorized_devices'] = array_values(array_unique($data['authorized_devices']));
        }

        $session = CourseSession::create($data);

        return response()->json([
            'message' => 'Course session created successfully',
            'session' => $session->loadCount(['attendance as present_count' => function($q) {
                $q->where('is_present', true);
            }])
        ], 201);
    }


    public function show(CourseSession $courseSession)
    {
        return $courseSession->load(['attendance' => function($q) {
            $q->orderBy('matric_number');
        }])->loadCount(['attendance as present_count' => function($q) {
            $q->where('is_present', true);
        }]);
    }

    public function update(Request $request, CourseSession $courseSession)
    {
        $data = $request->validate([
            'course_code' => 'sometimes|string|max:50',
            'start_time' => 'sometimes|date',
            'end_time' => 'sometimes|date|after:start_time',
            'authorized_devices' => 'nullable|array',
            'authorized_devices.*' => 'string|max:255',
        ]);

        // If course_code is being updated, validate it
        if (isset($data['course_code'])) {
            $pseudoCourses = $this->getPseudoCourses();
            if (!in_array($data['course_code'], $pseudoCourses)) {
                $availableCourses = $this->getAvailableCourses();
                if (!in_array($data['course_code'], $availableCourses)) {
                    return response()->json([
                        'message' => 'Invalid course code. Please select from available courses.',
                        'available_courses' => array_merge($availableCourses, $pseudoCourses)
                    ], 422);
                }
            }
        }

        // Ensure authorized_devices is stored as JSON
        if (isset($data['authorized_devices'])) {
            $data['authorized_devices'] = array_values(array_unique($data['authorized_devices']));
        }

        $courseSession->update($data);

        return response()->json([
            'message' => 'Course session updated successfully',
            'session' => $courseSession->loadCount(['attendance as present_count' => function($q) {
                $q->where('is_present', true);
            }])
        ]);
    }

    public function destroy(CourseSession $courseSession)
    {
        DB::transaction(function () use ($courseSession) {
            // Delete associated attendance records
            $courseSession->attendance()->delete();
            $courseSession->delete();
        });

        return response()->json([
            'message' => 'Course session and associated attendance records deleted successfully'
        ]);
    }

    /**
     * Get available courses for dropdown (Real courses from database + portal)
     */
    
  // In app/Http/Controllers/Api/CourseSessionController.php


         public function createFlexibleSession()
    {
        try {
            // Create a session that covers ALL time (for processing all historical logs)
            $session = CourseSession::create([
                'course_code' => 'HISTORICAL ATTENDANCE',
                'start_time' => now()->subYears(10), // Start 10 years ago
                'end_time' => now()->addYears(10),   // End 10 years from now
                'authorized_devices' => [] // All devices authorized
            ]);

            \Log::info("✅ Flexible historical session created: {$session->id}");

            return response()->json([
                'message' => 'Flexible session created for processing all historical logs',
                'session' => [
                    'id' => $session->id,
                    'course_code' => $session->course_code,
                    'start_time' => $session->start_time,
                    'end_time' => $session->end_time,
                    'authorized_devices' => $session->authorized_devices
                ]
            ]);

        } catch (\Exception $e) {
            \Log::error('Failed to create flexible session: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to create session'], 500);
        }
    }

    private function getAvailableCourses()
    {
        $existingCourses = CourseSession::distinct()->pluck('course_code')->toArray();
        
        $sampleCourses = [
            'ARC 401', 'ARC 403', 'GST 401', 'GEL 401',
            'ARC 501', 'ARC 502', 'GST 501', 'GEL 501',
            'HISTORICAL ATTENDANCE', 'ATTENDANCE PROCESSING'
        ];
        
        $allCourses = array_unique(array_merge($existingCourses, $sampleCourses));
        sort($allCourses);
        
        return $allCourses;
    }

    public function getCourses()
    {
        return response()->json([
            'courses' => $this->getAvailableCourses()
        ]);
    }

    
}