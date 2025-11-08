<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\CourseSession;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AttendanceController extends Controller
{
     public function index(Request $request)
    {
        $query = Attendance::with(['session' => function($q) {
            $q->select('id', 'course_code', 'start_time', 'end_time');
        }]);

        if ($request->filled('session_id')) {
            $query->where('session_id', $request->session_id);
        }

        if ($request->filled('matric_number')) {
            $query->where('matric_number', $request->matric_number);
        }

        if ($request->filled('course_code')) {
            $query->whereHas('session', function($q) use ($request) {
                $q->where('course_code', $request->course_code);
            });
        }

        if ($request->filled('date')) {
            $query->whereDate('attendance_date', $request->date);
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('attendance_date', [
                $request->from_date,
                $request->to_date
            ]);
        }

        if ($request->filled('is_present')) {
            $query->where('is_present', $request->boolean('is_present'));
        }

        return $query->orderBy('attendance_date', 'desc')->paginate(50);
    }

    

    public function show(Attendance $attendance)
    {
        return $attendance->load(['session' => function($q) {
            $q->select('id', 'course_code', 'start_time', 'end_time');
        }]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'session_id' => 'required|exists:course_sessions,id',
            'matric_number' => 'required|string|max:255',
            'is_present' => 'sometimes|boolean',
            'attendance_date' => 'sometimes|date',
        ]);

        // Set default attendance_date to now if not provided
        if (!isset($data['attendance_date'])) {
            $data['attendance_date'] = Carbon::now();
        }

        // Set default is_present to true if not provided
        if (!isset($data['is_present'])) {
            $data['is_present'] = true;
        }

        $attendance = Attendance::updateOrCreate(
            [
                'session_id' => $data['session_id'],
                'matric_number' => $data['matric_number']
            ],
            [
                'is_present' => $data['is_present'],
                'attendance_date' => $data['attendance_date']
            ]
        );

        return response()->json([
            'message' => $attendance->wasRecentlyCreated ? 'Attendance recorded successfully' : 'Attendance updated successfully',
            'attendance' => $attendance->load(['session' => function($q) {
                $q->select('id', 'course_code', 'start_time', 'end_time');
            }])
        ], $attendance->wasRecentlyCreated ? 201 : 200);
    }

    public function update(Request $request, Attendance $attendance)
    {
        $data = $request->validate([
            'is_present' => 'sometimes|boolean',
            'attendance_date' => 'sometimes|date',
        ]);

        $attendance->update($data);

        return response()->json([
            'message' => 'Attendance updated successfully',
            'attendance' => $attendance->load(['session' => function($q) {
                $q->select('id', 'course_code', 'start_time', 'end_time');
            }])
        ]);
    }

    public function destroy(Attendance $attendance)
    {
        $attendance->delete();

        return response()->json([
            'message' => 'Attendance record deleted successfully'
        ]);
    }

    public function publicLookup($matric_number)
    {
        $records = Attendance::where('matric_number', $matric_number)
            ->with(['session' => function($q) {
                $q->select('id', 'course_code', 'start_time', 'end_time');
            }])
            ->orderBy('attendance_date', 'desc')
            ->get();

        if ($records->isEmpty()) {
            return response()->json([
                'status' => 'not_found',
                'message' => 'No attendance records found for this matric number'
            ], 404);
        }

        $presentCount = $records->where('is_present', true)->count();
        $absentCount = $records->where('is_present', false)->count();

        return response()->json([
            'status' => 'success',
            'matric_number' => $matric_number,
            'total_present' => $presentCount,
            'total_absent' => $absentCount,
            'total_sessions' => $records->count(),
            'attendance_rate' => $records->count() > 0 ? round(($presentCount / $records->count()) * 100, 2) : 0,
            'records' => $records->map(function($record) {
                return [
                    'session_id' => $record->session_id,
                    'course_code' => $record->session->course_code,
                    'session_time' => $record->session->start_time . ' to ' . $record->session->end_time,
                    'is_present' => $record->is_present,
                    'attendance_date' => $record->attendance_date,
                    'recorded_at' => $record->created_at
                ];
            })
        ]);
    }

    /**
     * Get attendance statistics for a specific session or date range
     */
    public function statistics(Request $request)
    {
        $query = Attendance::query();

        if ($request->filled('session_id')) {
            $query->where('session_id', $request->session_id);
        }

        if ($request->filled('course_code')) {
            $query->whereHas('session', function($q) use ($request) {
                $q->where('course_code', $request->course_code);
            });
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('attendance_date', [
                $request->from_date,
                $request->to_date
            ]);
        }

        $totalRecords = $query->count();
        $presentCount = (clone $query)->where('is_present', true)->count();
        $absentCount = (clone $query)->where('is_present', false)->count();

        return response()->json([
            'total_records' => $totalRecords,
            'present_count' => $presentCount,
            'absent_count' => $absentCount,
            'attendance_rate' => $totalRecords > 0 ? round(($presentCount / $totalRecords) * 100, 2) : 0,
        ]);
    }

    /**
     * Bulk attendance update for a session
     */
    public function bulkUpdate(Request $request)
    {
        $data = $request->validate([
            'session_id' => 'required|exists:course_sessions,id',
            'attendances' => 'required|array',
            'attendances.*.matric_number' => 'required|string|max:255',
            'attendances.*.is_present' => 'required|boolean',
            'attendances.*.attendance_date' => 'sometimes|date',
        ]);

        $updatedCount = 0;
        $createdCount = 0;

        foreach ($data['attendances'] as $attendanceData) {
            $attendance = Attendance::updateOrCreate(
                [
                    'session_id' => $data['session_id'],
                    'matric_number' => $attendanceData['matric_number']
                ],
                [
                    'is_present' => $attendanceData['is_present'],
                    'attendance_date' => $attendanceData['attendance_date'] ?? Carbon::now()
                ]
            );

            if ($attendance->wasRecentlyCreated) {
                $createdCount++;
            } else {
                $updatedCount++;
            }
        }

        return response()->json([
            'message' => 'Bulk attendance update completed',
            'created' => $createdCount,
            'updated' => $updatedCount,
            'total' => $createdCount + $updatedCount
        ]);
    }
}