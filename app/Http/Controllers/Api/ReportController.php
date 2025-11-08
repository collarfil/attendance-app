<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Attendance;
use App\Models\CourseSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ReportController extends Controller
{
    /**
     * Generate class qualification report using REAL data
     */
    public function generateClassReport(Request $request)
    {
        $request->validate([
            'department' => 'required|string',
            'level' => 'required|string',
            'semester' => 'required|string',
        ]);

        $qualificationThreshold = Setting::get('qualification_threshold', 75);
        
        // Get REAL attendance data from your existing tables
        $classData = $this->getRealClassAttendanceData(
            $request->department, 
            $request->level, 
            $request->semester
        );
        
        $data = [
            'department' => $request->department,
            'level' => $request->level,
            'semester' => $request->semester,
            'threshold' => $qualificationThreshold,
            'students' => $classData['students'],
            'summary' => $classData['summary'],
            'courses' => $classData['courses'],
            'generated_date' => now()->format('Y-m-d H:i:s'),
            'university_name' => 'BOWEN UNIVERSITY IWO',
            'session' => Setting::get('current_session', '2025/2026 Session'),
        ];

        // Generate HTML content
        $htmlContent = $this->generateBowenReportHtml($data);
        
        // Save as HTML file
        $filename = 'bowen-class-report-' . \Str::slug($request->department) . '-level-' . $request->level . '-' . time() . '.html';
        Storage::disk('public')->put($filename, $htmlContent);

        return response()->json([
            'message' => 'Class report generated successfully',
            'download_url' => asset('storage/' . $filename),
            'print_url' => asset('storage/' . $filename) . '?print=true',
            'data' => $data
        ]);
    }

    /**
     * Get REAL attendance data from your database
     */
    private function getRealClassAttendanceData($department, $level, $semester)
    {
        // First, try to sync students from portal to ensure we have latest data
        $this->syncStudentsFromPortal($department, $level);
        
        $studentsData = DB::table('attendances as a')
            ->join('course_sessions as cs', 'a.session_id', '=', 'cs.id')
            ->join('students as s', 'a.matric_number', '=', 's.matric_number')
            ->where('s.department', $department)
            ->where('s.level', $level)
            ->where('cs.semester', $semester)
            ->select(
                's.matric_number',
                DB::raw('CONCAT(s.first_name, " ", s.last_name) as student_name'),
                DB::raw('COUNT(a.id) as total_sessions'),
                DB::raw('SUM(CASE WHEN a.is_present = 1 THEN 1 ELSE 0 END) as attended_sessions'),
                DB::raw('(SUM(CASE WHEN a.is_present = 1 THEN 1 ELSE 0 END) / COUNT(a.id)) * 100 as attendance_percentage')
            )
            ->groupBy('s.matric_number', 's.first_name', 's.last_name')
            ->get();

        $qualifiedCount = 0;
        $studentResults = [];
        $qualificationThreshold = Setting::get('qualification_threshold', 75);

        foreach ($studentsData as $student) {
            $qualifies = $student->attendance_percentage >= $qualificationThreshold;
            
            if ($qualifies) {
                $qualifiedCount++;
            }

            $studentResults[] = [
                'matric_number' => $student->matric_number,
                'name' => $student->student_name,
                'attendance_percentage' => round($student->attendance_percentage, 2),
                'total_sessions' => $student->total_sessions,
                'attended_sessions' => $student->attended_sessions,
                'qualifies' => $qualifies,
            ];
        }

        // Get course statistics
        $courseData = $this->getCourseStatistics($department, $level, $semester);

        return [
            'students' => $studentResults,
            'courses' => $courseData,
            'summary' => [
                'total_students' => count($studentResults),
                'qualified_count' => $qualifiedCount,
                'not_qualified_count' => count($studentResults) - $qualifiedCount,
                'qualification_rate' => count($studentResults) > 0 ? 
                    round(($qualifiedCount / count($studentResults)) * 100, 2) : 0,
            ]
        ];
    }

    /**
     * Sync students from University portal
     */
    private function syncStudentsFromPortal($department, $level)
    {
        try {
            $portalBaseUrl = env('UNIVERSITY_PORTAL_URL', 'https://portal.bowen.edu.ng');
            $apiToken = env('UNIVERSITY_PORTAL_API_TOKEN');
            
            // Call university portal API to get students
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiToken,
                'Accept' => 'application/json',
            ])->get($portalBaseUrl . '/api/students', [
                'department' => $department,
                'level' => $level,
                'session' => Setting::get('current_session', '2025/2026')
            ]);

            if ($response->successful()) {
                $portalStudents = $response->json();
                
                foreach ($portalStudents as $portalStudent) {
                    DB::table('students')->updateOrInsert(
                        ['matric_number' => $portalStudent['matric_number']],
                        [
                            'first_name' => $portalStudent['first_name'],
                            'last_name' => $portalStudent['last_name'],
                            'middle_name' => $portalStudent['middle_name'] ?? null,
                            'level' => $portalStudent['level'],
                            'department' => $portalStudent['department'],
                            'faculty' => $portalStudent['faculty'],
                            'program' => $portalStudent['program'],
                            'session' => $portalStudent['session'],
                            'is_active' => true,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );
                }
                
                \Log::info("Synced " . count($portalStudents) . " students from portal for $department Level $level");
            }
        } catch (\Exception $e) {
            \Log::error("Failed to sync students from portal: " . $e->getMessage());
            // Continue without failing - use existing data
        }
    }

    /**
     * Get course statistics from your database
     */
    private function getCourseStatistics($department, $level, $semester)
    {
        $courseStats = DB::table('attendances as a')
            ->join('course_sessions as cs', 'a.session_id', '=', 'cs.id')
            ->join('students as s', 'a.matric_number', '=', 's.matric_number')
            ->where('s.department', $department)
            ->where('s.level', $level)
            ->where('cs.semester', $semester)
            ->select(
                'cs.course_code',
                DB::raw('COUNT(DISTINCT s.matric_number) as total_students'),
                DB::raw('AVG(CASE WHEN a.is_present = 1 THEN 100 ELSE 0 END) as average_attendance'),
                DB::raw('COUNT(DISTINCT CASE WHEN 
                    (SELECT COUNT(*) FROM attendances a2 
                     JOIN course_sessions cs2 ON a2.session_id = cs2.id 
                     WHERE a2.matric_number = s.matric_number 
                     AND cs2.course_code = cs.course_code 
                     AND a2.is_present = 1) / 
                    GREATEST((SELECT COUNT(*) FROM course_sessions cs3 
                     WHERE cs3.course_code = cs.course_code 
                     AND cs3.semester = cs.semester), 1) >= ' . (Setting::get('qualification_threshold', 75) / 100) . ' 
                     THEN s.matric_number END) as qualified_students')
            )
            ->groupBy('cs.course_code')
            ->get();

        $courses = [];
        foreach ($courseStats as $course) {
            $courses[] = [
                'code' => $course->course_code,
                'title' => $this->getCourseTitle($course->course_code),
                'average_attendance' => round($course->average_attendance, 2),
                'qualified_students' => $course->qualified_students,
                'total_students' => $course->total_students,
                'qualification_rate' => $course->total_students > 0 ? 
                    round(($course->qualified_students / $course->total_students) * 100, 2) : 0,
            ];
        }

        return $courses;
    }

    /**
     * Get course title from database or default mapping
     */
    private function getCourseTitle($courseCode)
    {
        // Try to get from courses table first
        $course = DB::table('courses')->where('course_code', $courseCode)->first();
        if ($course) {
            return $course->course_title;
        }

        // Fallback to default mapping
        $titles = [
            'CSC101' => 'Introduction to Computer Science',
            'MTH101' => 'General Mathematics I',
            'PHY101' => 'General Physics I',
            'GST101' => 'Use of English',
            'GST103' => 'Philosophy and Logic',
            'STA101' => 'Introduction to Statistics',
            'CHM101' => 'General Chemistry',
            'BIO101' => 'General Biology',
            // Add more course mappings as needed
        ];

        return $titles[$courseCode] ?? $courseCode;
    }

    /**
     * Get class summary for preview
     */
    public function getClassSummary(Request $request)
    {
        $request->validate([
            'department' => 'required|string',
            'level' => 'required|string',
            'semester' => 'required|string',
        ]);

        $classData = $this->getRealClassAttendanceData(
            $request->department, 
            $request->level, 
            $request->semester
        );
        
        return response()->json([
            'department' => $request->department,
            'level' => $request->level,
            'semester' => $request->semester,
            'summary' => $classData['summary'],
            'sample_students' => array_slice($classData['students'], 0, 5),
            'courses' => $classData['courses'],
        ]);
    }

    /**
     * Get dynamic dropdown data from University portal
     */
    public function getPortalData(Request $request)
    {
        try {
            $portalBaseUrl = env('UNIVERSITY_PORTAL_URL', 'https://portal.bowen.edu.ng');
            $apiToken = env('UNIVERSITY_PORTAL_API_TOKEN');
            
            // Get departments
            $departmentsResponse = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiToken,
            ])->get($portalBaseUrl . '/api/departments');
            
            // Get semesters
            $semestersResponse = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiToken,
            ])->get($portalBaseUrl . '/api/semesters');

            $departments = $departmentsResponse->successful() ? $departmentsResponse->json() : [];
            $semesters = $semestersResponse->successful() ? $semestersResponse->json() : [];

            return response()->json([
                'departments' => $departments,
                'semesters' => $semesters,
                'levels' => ['100', '200', '300', '400', '500'] // Standard levels
            ]);

        } catch (\Exception $e) {
            // Fallback to default data if portal is unavailable
            return response()->json([
                'departments' => [
                    'Computer Science',
                    'Electrical Engineering',
                    'Business Administration',
                    'Mechanical Engineering',
                    'Civil Engineering',
                    'Mass Communication',
                    'Biochemistry',
                    'Microbiology'
                ],
                'semesters' => [
                    'First Semester 2024',
                    'Second Semester 2024',
                    'First Semester 2023',
                    'Second Semester 2023'
                ],
                'levels' => ['100', '200', '300', '400', '500']
            ]);
        }
    }

    /**
     * Generate Bowen University styled report HTML
     */
    private function generateBowenReportHtml($data)
    {
        $html = '
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BOWEN UNIVERSITY IWO - Class Attendance Report</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; 
            font-size: 12px; 
            line-height: 1.4;
            color: #333;
            background: #fff;
            padding: 15px;
        }
        
        .container { max-width: 1100px; margin: 0 auto; }
        
        .header { 
            text-align: center; 
            margin-bottom: 20px; 
            padding-bottom: 15px;
            border-bottom: 3px double #2C3E50;
        }
        
        .university { 
            font-size: 22px; 
            font-weight: bold; 
            color: #2C3E50;
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        
        .title { 
            font-size: 16px; 
            margin: 8px 0; 
            color: #34495E;
            font-weight: 600;
        }
        
        .class-info { 
            margin: 20px 0; 
            background: #F8F9FA;
            padding: 15px;
            border-radius: 6px;
            border-left: 4px solid #3498DB;
        }
        
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        
        .summary-card {
            background: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-top: 4px solid;
        }
        
        .students-table, .courses-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin: 20px 0; 
            font-size: 11px;
        }
        
        .students-table th { 
            background-color: #2C3E50; 
            color: white; 
            padding: 10px 8px; 
            text-align: left; 
        }
        
        .status-qualified { 
            background-color: #D4EDDA; 
            color: #155724; 
            font-weight: bold;
            padding: 4px 8px;
            border-radius: 4px;
        }
        
        .status-not-qualified { 
            background-color: #F8D7DA; 
            color: #721C24; 
            font-weight: bold;
            padding: 4px 8px;
            border-radius: 4px;
        }
        
        @media print {
            body { padding: 10px; font-size: 10px; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="university">BOWEN UNIVERSITY IWO</div>
            <div class="title">FIRST SEMESTER ATTENDANCE REPORT</div>
            <div class="subtitle">' . $data['session'] . ' - ' . $data['semester'] . '</div>
        </div>

        <div class="class-info">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px;">
                <div style="display: flex; justify-content: space-between;">
                    <span style="font-weight: bold; color: #2C3E50;">Department:</span>
                    <span style="font-weight: bold; color: #2980B9;">' . $data['department'] . '</span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="font-weight: bold; color: #2C3E50;">Level:</span>
                    <span style="font-weight: bold; color: #2980B9;">' . $data['level'] . ' Level</span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="font-weight: bold; color: #2C3E50;">Qualification Threshold:</span>
                    <span style="font-weight: bold; color: #2980B9;">' . $data['threshold'] . '%</span>
                </div>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="summary-cards">
            <div class="summary-card" style="border-top-color: #3498DB;">
                <div style="font-size: 24px; font-weight: bold; margin: 5px 0;">' . $data['summary']['total_students'] . '</div>
                <div style="font-size: 12px; color: #7F8C8D;">Total Students</div>
            </div>
            <div class="summary-card" style="border-top-color: #27AE60;">
                <div style="font-size: 24px; font-weight: bold; margin: 5px 0;">' . $data['summary']['qualified_count'] . '</div>
                <div style="font-size: 12px; color: #7F8C8D;">Qualified</div>
            </div>
            <div class="summary-card" style="border-top-color: #E74C3C;">
                <div style="font-size: 24px; font-weight: bold; margin: 5px 0;">' . $data['summary']['not_qualified_count'] . '</div>
                <div style="font-size: 12px; color: #7F8C8D;">Not Qualified</div>
            </div>
            <div class="summary-card" style="border-top-color: #F39C12;">
                <div style="font-size: 24px; font-weight: bold; margin: 5px 0;">' . number_format($data['summary']['qualification_rate'], 1) . '%</div>
                <div style="font-size: 12px; color: #7F8C8D;">Qualification Rate</div>
            </div>
        </div>

        <!-- Students List -->
        <div style="font-size: 14px; font-weight: bold; color: #2C3E50; margin-bottom: 10px; padding-bottom: 5px; border-bottom: 2px solid #3498DB;">
            STUDENT QUALIFICATION STATUS
        </div>
        <table class="students-table">
            <thead>
                <tr>
                    <th style="width: 120px;">Matric Number</th>
                    <th style="width: 200px;">Student Name</th>
                    <th style="width: 80px; text-align: center;">Attendance %</th>
                    <th>Sessions Attended</th>
                    <th style="width: 100px; text-align: center;">Qualification Status</th>
                </tr>
            </thead>
            <tbody>';
        
        foreach ($data['students'] as $student) {
            $statusClass = $student['qualifies'] ? 'status-qualified' : 'status-not-qualified';
            $statusText = $student['qualifies'] ? 'QUALIFIED' : 'NOT QUALIFIED';
            
            $html .= '
                <tr>
                    <td><strong>' . $student['matric_number'] . '</strong></td>
                    <td>' . $student['name'] . '</td>
                    <td style="text-align: center;"><strong>' . number_format($student['attendance_percentage'], 1) . '%</strong></td>
                    <td>' . $student['attended_sessions'] . '/' . $student['total_sessions'] . '</td>
                    <td style="text-align: center;" class="' . $statusClass . '">' . $statusText . '</td>
                </tr>';
        }
        
        $html .= '
            </tbody>
        </table>

        <!-- Course Summary -->
        <div style="margin: 25px 0;">
            <div style="font-size: 14px; font-weight: bold; color: #2C3E50; margin-bottom: 10px; padding-bottom: 5px; border-bottom: 2px solid #3498DB;">
                COURSE PERFORMANCE SUMMARY
            </div>
            <table class="courses-table">
                <thead>
                    <tr>
                        <th>Course Code</th>
                        <th>Course Title</th>
                        <th>Avg Attendance %</th>
                        <th>Qualified Students</th>
                        <th>Qualification Rate</th>
                    </tr>
                </thead>
                <tbody>';
        
        foreach ($data['courses'] as $course) {
            $html .= '
                <tr>
                    <td><strong>' . $course['code'] . '</strong></td>
                    <td>' . $course['title'] . '</td>
                    <td>' . number_format($course['average_attendance'], 1) . '%</td>
                    <td>' . $course['qualified_students'] . '/' . $course['total_students'] . '</td>
                    <td>' . number_format($course['qualification_rate'], 1) . '%</td>
                </tr>';
        }
        
        $html .= '
                </tbody>
            </table>
        </div>

        <div style="margin-top: 30px; text-align: center; font-size: 10px; color: #7F8C8D; padding-top: 15px; border-top: 1px solid #DDD;">
            <div>Generated on: ' . $data['generated_date'] . '</div>
            <div>Official Document - BOWEN UNIVERSITY IWO Attendance System</div>
            <div class="no-print" style="margin-top: 15px;">
                <em>Tip: Use browser print (Ctrl+P) to save as PDF</em>
            </div>
        </div>
        
        <div class="no-print" style="text-align: center; margin-top: 20px;">
            <button onclick="window.print()" style="
                background: #3498db;
                color: white;
                border: none;
                padding: 10px 20px;
                border-radius: 5px;
                cursor: pointer;
                font-size: 12px;
                margin: 5px;
            ">🖨️ Print Report</button>
        </div>
    </div>
    
    <script>
        if (window.location.search.includes("print=true")) {
            window.print();
        }
    </script>
</body>
</html>';

        return $html;
    }
}