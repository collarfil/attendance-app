<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FingerprintTemplate;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FingerprintTemplateController extends Controller
{
    /**
     * Retrieves all fingerprint templates, grouped by matric_number.
     * This version includes compatibility aliases for 'finger_id' and 'created_at'.
     */
    // In your FingerprintTemplateController.php
public function index(Request $request)
{
    // Default to grouped view for display, but include individual IDs for editing
    $grouped = $request->get('grouped', 'true') === 'true';
    
    if ($grouped) {
        return $this->getGroupedTemplates($request);
    } else {
        return $this->getIndividualTemplates($request);
    }
}

/**
 * Returns templates grouped by matric_number (for display)
 * But includes individual IDs for editing
 */
private function getGroupedTemplates(Request $request)
{
    $query = FingerprintTemplate::select([
        'id', // Include ID for editing
        'matric_number', 
        'finger_id', 
        'device_serial', 
        'created_at', 
        'updated_at'
    ]);

    // Add search functionality
    if ($request->has('q') && !empty($request->q)) {
        $searchTerm = $request->q;
        $query->where(function($q) use ($searchTerm) {
            $q->where('matric_number', 'like', "%{$searchTerm}%")
              ->orWhere('device_serial', 'like', "%{$searchTerm}%");
        });
    }

    $templates = $query->orderBy('matric_number')->orderBy('finger_id')->get();
    $groupedTemplates = $templates->groupBy('matric_number');

    $result = $groupedTemplates->map(function ($group) {
        $first = $group->first();
        $fingerIds = $group->pluck('finger_id')->sort()->values()->all();
        $fingerIdsSummary = implode(', ', $fingerIds);
        $firstEnrollmentAt = $group->min('created_at')->toDateTimeString();

        return [
            // Main display fields (grouped)
            'matric_number' => $first->matric_number,
            'finger_id' => $fingerIdsSummary, // This shows as "4, 5" etc.
            'created_at' => $firstEnrollmentAt,
            'device_serial' => $first->device_serial,
            
            // Additional grouped info
            'finger_ids' => $fingerIds,
            'finger_ids_summary' => $fingerIdsSummary,
            'finger_count' => $group->count(),
            'first_enrollment_at' => $firstEnrollmentAt,
            'latest_update_at' => $group->max('updated_at')->toDateTimeString(),
            
            // Individual record info for editing
            'individual_ids' => $group->pluck('id')->toArray(),
            'individual_templates' => $group->map(function($item) {
                return [
                    'id' => $item->id,
                    'finger_id' => $item->finger_id,
                    'device_serial' => $item->device_serial,
                    'created_at' => $item->created_at,
                    'updated_at' => $item->updated_at
                ];
            })->values()
        ];
    })->values();

    return $result;
}

/**
 * Returns individual template records (only when explicitly requested)
 */
private function getIndividualTemplates(Request $request)
{
    $query = FingerprintTemplate::select([
        'id',
        'matric_number', 
        'finger_id', 
        'device_serial', 
        'created_at', 
        'updated_at'
    ]);

    if ($request->has('q') && !empty($request->q)) {
        $searchTerm = $request->q;
        $query->where(function($q) use ($searchTerm) {
            $q->where('matric_number', 'like', "%{$searchTerm}%")
              ->orWhere('device_serial', 'like', "%{$searchTerm}%");
        });
    }

    return $query->orderBy('matric_number')->orderBy('finger_id')->get();
}

    public function store(Request $request)
    {
        // 1. Validation
        $data = $request->validate([
            'matric_number' => 'required|string',
            'finger_id' => 'required|integer|min:0|max:9',
            // template_data comes base64 encoded from Python
            'template_data' => 'required|string', 
            'device_serial' => 'nullable|string',
        ]);

        // Clean up serial: trim whitespace and set empty string to null
        $serial = $data['device_serial'];
        if (is_string($serial)) {
            $serial = trim($serial);
        }
        $cleanedSerial = empty($serial) ? null : $serial;

        // Prepare data for insertion/update. Note: template_data is base64 decoded here.
        $templateData = [
            'matric_number' => $data['matric_number'],
            'finger_id' => $data['finger_id'],
            'template_data' => base64_decode($data['template_data']),
            'device_serial' => $cleanedSerial, // Use the cleaned serial value
        ];

        /*
         * 2. UPSERT LOGIC (Update or Create)
         */
        $template = FingerprintTemplate::updateOrCreate(
            [
                'matric_number' => $data['matric_number'],
                'finger_id' => $data['finger_id'],
            ],
            $templateData
        );
        
        // Laravel's Eloquent model can tell us if the model was just created
        $status = $template->wasRecentlyCreated ? Response::HTTP_CREATED : Response::HTTP_OK;
        $message = $template->wasRecentlyCreated ? 'New template successfully CREATED.' : 'Existing template successfully UPDATED (device serial and template).';

        // Return response without binary template_data to avoid UTF-8 encoding issues
        return response()->json([
            'message' => $message,
            'matric_number' => $template->matric_number,
            'finger_id' => $template->finger_id,
            'device_serial' => $template->device_serial,
            'action' => $template->wasRecentlyCreated ? 'created' : 'updated',
            'id' => $template->id
        ], $status);
    }

    public function show(FingerprintTemplate $fingerprintTemplate)
    {
        // Return without template_data to avoid UTF-8 encoding issues
        return [
            'id' => $fingerprintTemplate->id,
            'matric_number' => $fingerprintTemplate->matric_number,
            'finger_id' => $fingerprintTemplate->finger_id,
            'device_serial' => $fingerprintTemplate->device_serial,
            'created_at' => $fingerprintTemplate->created_at,
            'updated_at' => $fingerprintTemplate->updated_at,
        ];
    }

    public function update(Request $request, $id)
    {
        $template = FingerprintTemplate::findOrFail($id);

        $data = $request->validate([
            'matric_number' => 'required|string',
        ]);

        $template->update($data);

        // Return without template_data to avoid UTF-8 encoding issues
        return response()->json([
            'message' => 'Matric number updated successfully',
            'data' => [
                'id' => $template->id,
                'matric_number' => $template->matric_number,
                'finger_id' => $template->finger_id,
                'device_serial' => $template->device_serial,
                'created_at' => $template->created_at,
                'updated_at' => $template->updated_at,
            ]
        ]);
    }

    public function destroy(FingerprintTemplate $fingerprintTemplate)
    {
        $fingerprintTemplate->delete();
        return response()->noContent();
    }

    public function getByDeviceSerial($device_serial)
    {
        // Find all templates matching the given device serial number
        $templates = FingerprintTemplate::where('device_serial', $device_serial)
                                    // Select only the fields the Python script needs
                                    ->select('matric_number', 'finger_id', 'template_data', 'device_serial')
                                    ->get();

        // Return the collection of templates as JSON
        return response()->json($templates);
    }
    /**
     * Additional endpoint to get template data as base64 when needed
     */
    public function getTemplateData($id)
    {
        $template = FingerprintTemplate::findOrFail($id);
        
        return response()->json([
            'id' => $template->id,
            'matric_number' => $template->matric_number,
            'finger_id' => $template->finger_id,
            'template_data' => base64_encode($template->template_data),
            'template_size' => strlen($template->template_data)
        ]);
    }
}
