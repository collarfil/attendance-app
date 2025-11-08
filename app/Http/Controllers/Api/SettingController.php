<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SettingController extends Controller
{
    /**
     * Display all settings with pagination
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 50);
        $settings = Setting::orderBy('key')->paginate($perPage);
        
        return response()->json([
            'data' => $settings->items(),
            'meta' => [
                'current_page' => $settings->currentPage(),
                'per_page' => $settings->perPage(),
                'total' => $settings->total(),
                'last_page' => $settings->lastPage(),
            ]
        ], 200);
    }

    /**
     * Display a specific setting by key
     */
    public function show($key)
    {
        $value = Setting::get($key);
        if ($value === null) {
            return response()->json([
                'message' => 'Setting not found',
                'key' => $key
            ], 404);
        }
        
        return response()->json([
            'key' => $key, 
            'value' => $value
        ], 200);
    }

    /**
     * Store or update a setting with validation
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'key' => 'required|string|max:255|regex:/^[a-zA-Z0-9_]+$/',
            'value' => 'required|string|max:1000',
        ], [
            'key.regex' => 'Key can only contain letters, numbers, and underscores',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $setting = Setting::set($request->key, $request->value);

            return response()->json([
                'message' => 'Setting saved successfully',
                'data' => $setting
            ], 201);
            
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to save setting',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk update settings
     */
    public function bulkUpdate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'settings' => 'required|array',
            'settings.*.key' => 'required|string|max:255',
            'settings.*.value' => 'required|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $updated = [];
        $errors = [];

        foreach ($request->settings as $settingData) {
            try {
                $setting = Setting::set($settingData['key'], $settingData['value']);
                $updated[] = $setting;
            } catch (\Exception $e) {
                $errors[] = [
                    'key' => $settingData['key'],
                    'error' => $e->getMessage()
                ];
            }
        }

        return response()->json([
            'message' => 'Bulk update completed',
            'updated' => count($updated),
            'errors' => $errors,
            'data' => $updated
        ], 200);
    }

    /**
     * Delete a setting by key
     */
    public function destroy($key)
    {
        $setting = Setting::where('key', $key)->first();
        
        if (!$setting) {
            return response()->json([
                'message' => 'Setting not found',
                'key' => $key
            ], 404);
        }

        try {
            $setting->delete();

            return response()->json([
                'message' => 'Setting deleted successfully',
                'deleted_key' => $key
            ], 200);
            
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to delete setting',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get academic settings (commonly used settings)
     */
    public function academicSettings()
    {
        $academicKeys = [
            'qualification_threshold',
            'minimum_attendance',
            'semester_start_date',
            'semester_end_date',
            'current_session',
            'current_semester',
            'attendance_warning_threshold',
            'auto_qualification_enabled'
        ];

        $settings = [];
        foreach ($academicKeys as $key) {
            $settings[$key] = Setting::get($key);
        }

        return response()->json([
            'message' => 'Academic settings retrieved',
            'data' => $settings
        ], 200);
    }
}