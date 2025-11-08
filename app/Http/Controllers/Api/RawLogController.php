<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RawLog;
use App\Models\CourseSession;
use App\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;

class RawLogController extends Controller
{
    // ... keep your existing processAttendanceFromLogs and getProcessingStats methods ...

    /**
     * Get all raw logs for display - UPDATED
     */
    public function getAllLogs(Request $request)
    {
        try {
            $query = RawLog::query();
            
            if ($request->filled('matric_number')) {
                $query->where('matric_number', 'like', '%' . $request->matric_number . '%');
            }
            
            if ($request->filled('device_serial')) {
                $query->where('device_serial', 'like', '%' . $request->device_serial . '%');
            }

            if ($request->filled('date')) {
                $query->whereDate('log_timestamp', $request->date);
            }

            // Handle unprocessed filter
            if ($request->filled('only_unprocessed') && $request->only_unprocessed === 'true') {
                $query->where('is_processed', false);
            }

            $logs = $query->orderBy('log_timestamp', 'desc')->paginate(50);

            return response()->json([
                'data' => $logs->items(),
                'total' => $logs->total(),
                'current_page' => $logs->currentPage(),
                'per_page' => $logs->perPage(),
                'last_page' => $logs->lastPage(),
                'has_data' => $logs->total() > 0 // Add this flag
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to fetch logs: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to fetch logs'], 500);
        }
    }

    public function processAttendanceFromLogs(Request $request)
    {
        Log::info('🚀 PROCESSING ATTENDANCE FROM RAW LOGS');
        
        try {
            // Get logs that are processed in raw_logs but need to be in attendance table
            $logsToProcess = RawLog::whereNotNull('matric_number')
                ->where('matric_number', '!=', '')
                ->orderBy('log_timestamp')
                ->get();

            Log::info("📊 Found {$logsToProcess->count()} logs with matric numbers to process into attendance");

            $attendanceCreated = 0;
            $attendanceUpdated = 0;

            if ($logsToProcess->count() === 0) {
                Log::warning('❌ No logs with matric numbers found');
                return response()->json([
                    'message' => 'No logs with matric numbers found in raw_logs table',
                    'attendance_records_created' => 0,
                    'attendance_records_updated' => 0,
                    'total_logs_processed' => 0
                ]);
            }

            // Get ALL sessions
            $sessions = CourseSession::all();
            Log::info("📚 Found {$sessions->count()} total course sessions");

            if ($sessions->count() === 0) {
                Log::warning('❌ NO SESSIONS FOUND - Cannot process logs without sessions');
                return response()->json([
                    'error' => 'No course sessions found. Please create at least one session first.',
                    'attendance_records_created' => 0,
                    'attendance_records_updated' => 0,
                    'total_logs_processed' => 0
                ], 400);
            }

            $processingDetails = [];

            foreach ($logsToProcess as $log) {
                $logDetail = [
                    'log_id' => $log->id,
                    'matric_number' => $log->matric_number,
                    'log_timestamp' => $log->log_timestamp,
                    'already_processed_in_raw' => $log->is_processed,
                    'session_matched' => false,
                    'attendance_action' => 'none'
                ];

                Log::info("🔄 Processing Log ID: {$log->id}, Matric: '{$log->matric_number}', Time: {$log->log_timestamp}");

                $sessionAssigned = false;

                foreach ($sessions as $session) {
                    Log::info("   🎯 Checking Session: {$session->id} - {$session->course_code}");

                    // Check device authorization (if specified)
                    $authorizedDevices = $session->authorized_devices ?? [];
                    if (!empty($authorizedDevices) && !in_array($log->device_serial, $authorizedDevices)) {
                        Log::info("   ❌ Device '{$log->device_serial}' not authorized for session {$session->id}");
                        continue;
                    }

                    Log::info("   ✅ Device authorized or no restrictions");

                    // Create attendance record
                    try {
                        $attendance = Attendance::updateOrCreate(
                            [
                                'session_id' => $session->id,
                                'matric_number' => $log->matric_number
                            ],
                            [
                                'is_present' => true,
                                'attendance_date' => $log->log_timestamp
                            ]
                        );

                        if ($attendance->wasRecentlyCreated) {
                            $attendanceCreated++;
                            Log::info("   ✅ NEW attendance record created: {$attendance->id}");
                            $logDetail['attendance_action'] = 'created';
                        } else {
                            $attendanceUpdated++;
                            Log::info("   📝 Updated existing attendance record: {$attendance->id}");
                            $logDetail['attendance_action'] = 'updated';
                        }

                        $sessionAssigned = true;
                        $logDetail['session_matched'] = true;
                        $logDetail['session_id'] = $session->id;
                        $logDetail['session_code'] = $session->course_code;
                        $logDetail['attendance_id'] = $attendance->id;
                        
                        break; // Assign to first matching session

                    } catch (\Exception $e) {
                        Log::error("   💥 Failed to create attendance: " . $e->getMessage());
                        $logDetail['error'] = $e->getMessage();
                    }
                }

                if (!$sessionAssigned) {
                    Log::warning("   ❌ No session found for log {$log->id}");
                    $logDetail['reason'] = 'No matching session found';
                }

                $processingDetails[] = $logDetail;
            }

            Log::info("🎉 ATTENDANCE PROCESSING COMPLETE: Created {$attendanceCreated} new records, Updated {$attendanceUpdated} existing records");

            return response()->json([
                'message' => 'Attendance processing from raw logs complete',
                'attendance_records_created' => $attendanceCreated,
                'attendance_records_updated' => $attendanceUpdated,
                'total_logs_processed' => $logsToProcess->count(),
                'processing_details' => $processingDetails,
                'summary' => [
                    'total_logs_found' => $logsToProcess->count(),
                    'new_attendance_records' => $attendanceCreated,
                    'updated_attendance_records' => $attendanceUpdated,
                    'sessions_available' => $sessions->count()
                ]
            ]);

        } catch (\Exception $e) {
            Log::error("💥 PROCESSING FAILED: " . $e->getMessage());
            Log::error("Stack trace: " . $e->getTraceAsString());
            
            return response()->json([
                'error' => 'Attendance processing failed',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get statistics about raw logs and attendance
     */
    public function getProcessingStats()
    {
        try {
            $totalRawLogs = RawLog::count();
            $rawLogsWithMatric = RawLog::whereNotNull('matric_number')->where('matric_number', '!=', '')->count();
            $processedRawLogs = RawLog::where('is_processed', true)->count();
            
            $totalSessions = CourseSession::count();
            $totalAttendance = Attendance::count();

            // Get sample of recent logs
            $recentLogs = RawLog::whereNotNull('matric_number')
                ->orderBy('log_timestamp', 'desc')
                ->limit(10)
                ->get()
                ->map(function($log) {
                    return [
                        'id' => $log->id,
                        'matric_number' => $log->matric_number,
                        'log_timestamp' => $log->log_timestamp,
                        'is_processed' => $log->is_processed,
                        'device_serial' => $log->device_serial,
                        'days_ago' => Carbon::parse($log->log_timestamp)->diffInDays(now())
                    ];
                });

            return response()->json([
                'stats' => [
                    'raw_logs' => [
                        'total' => $totalRawLogs,
                        'with_matric_numbers' => $rawLogsWithMatric,
                        'marked_processed' => $processedRawLogs
                    ],
                    'attendance' => [
                        'total_records' => $totalAttendance
                    ],
                    'sessions' => [
                        'total' => $totalSessions
                    ]
                ],
                'recent_logs_sample' => $recentLogs,
                'processing_ready' => $rawLogsWithMatric > 0 && $totalSessions > 0
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to get stats: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Debug attendance status
     */
    public function debugAttendanceStatus()
    {
        try {
            $totalLogs = RawLog::count();
            $logsWithMatric = RawLog::whereNotNull('matric_number')->where('matric_number', '!=', '')->count();
            $totalSessions = CourseSession::count();
            $totalAttendance = Attendance::count();

            // Get recent logs sample
            $recentLogs = RawLog::orderBy('log_timestamp', 'desc')
                ->limit(5)
                ->get()
                ->map(function($log) {
                    return [
                        'id' => $log->id,
                        'matric_number' => $log->matric_number,
                        'log_timestamp' => $log->log_timestamp,
                        'device_serial' => $log->device_serial,
                        'is_processed' => $log->is_processed
                    ];
                });

            return response()->json([
                'system_status' => 'operational',
                'counts' => [
                    'total_raw_logs' => $totalLogs,
                    'logs_with_matric_numbers' => $logsWithMatric,
                    'total_sessions' => $totalSessions,
                    'total_attendance_records' => $totalAttendance
                ],
                'recent_logs' => $recentLogs,
                'can_process' => $logsWithMatric > 0 && $totalSessions > 0,
                'message' => $logsWithMatric === 0 ? 'No logs with matric numbers found' : 
                           ($totalSessions === 0 ? 'No course sessions found' : 'Ready to process')
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Debug check failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all logs for display
     */
   

    /**
     
     * Process logs (legacy method)
     */
    public function index()
    {
        try {
            $logs = RawLog::orderBy('log_timestamp', 'desc')->paginate(50);
            
            return response()->json([
                'data' => $logs->items(),
                'total' => $logs->total(),
                'current_page' => $logs->currentPage(),
                'per_page' => $logs->perPage(),
                'last_page' => $logs->lastPage()
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to fetch logs: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to fetch logs'], 500);
        }
    }

    public function processLogs(Request $request)
    {
        // This can call the main processing method
        return $this->processAttendanceFromLogs($request);
    }

    /**
     * Create flexible session
     */
    public function createFlexibleSession(Request $request)
    {
        try {
            // Create a flexible session for attendance processing
            $session = CourseSession::create([
                'course_code' => 'FLEXIBLE-' . now()->format('Ymd-His'),
                'course_title' => 'Flexible Attendance Session',
                'session_date' => now()->format('Y-m-d'),
                'start_time' => '00:00',
                'end_time' => '23:59',
                'location' => 'Flexible',
                'authorized_devices' => [], // Allow all devices
                'is_flexible' => true
            ]);

            return response()->json([
                'message' => 'Flexible session created successfully',
                'session' => $session
            ]);

        } catch (\Exception $e) {
            Log::error("Failed to create flexible session: " . $e->getMessage());
            return response()->json([
                'error' => 'Failed to create flexible session',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $log = RawLog::findOrFail($id);
            $log->delete();

            return response()->json([
                'message' => 'Log deleted successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to delete log: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to delete log'], 500);
        }
    }
}
