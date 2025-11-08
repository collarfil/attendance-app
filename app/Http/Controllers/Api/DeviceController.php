<?php


namespace App\Http\Controllers\Api;


use App\Http\Controllers\Controller;
use App\Models\Device;
use Illuminate\Http\Request;


class DeviceController extends Controller
{
public function index()
{
    $devices = Device::paginate(20); // Avoids heavy load

    return response()->json([
        'status' => 'success',
        'count' => $devices->count(),
        'data' => $devices
    ], 200);
}



public function store(Request $request)
{
$data = $request->validate([
'serial_number' => 'required|string|unique:devices,serial_number',
'description' => 'nullable|string',
'college_label' => 'nullable|string',
]);


return Device::create($data);
}


public function show(Device $device)
{
return $device;
}


public function update(Request $request, Device $device)
{
$data = $request->validate([
'description' => 'nullable|string',
'college_label' => 'nullable|string',
]);


$device->update($data);
return $device;
}


public function destroy(Device $device)
{
$device->delete();
return response()->noContent();
}
}