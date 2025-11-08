<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\User;
use App\Models\RawLog;
use App\Models\FingerprintTemplate;

class DashboardController extends Controller
{
    public function stats()
    {
        return response()->json([
            'devices' => Device::count(),
            'logs' => RawLog::count(),
            'users' => User::count(),
            'enrollments' => FingerprintTemplate::count(),
            'message' => 'Stats loaded successfully'
        ]);
    }

    public function recentActivities(Request $request)
{
    // We'll gather latest rows from different tables, normalize them into a single array
    $items = [];

    // Latest users (registrations)
    $users = User::orderBy('created_at', 'desc')->take(5)->get();
    foreach ($users as $u) {
        $items[] = [
            'type' => 'user',
            'message' => "New user registered: {$u->name} ({$u->email})",
            'created_at' => $u->created_at,
        ];
    }

    // Latest devices (registered/updated)
    $devices = Device::orderBy('created_at', 'desc')->take(5)->get();
    foreach ($devices as $d) {
        $items[] = [
            'type' => 'device',
            'message' => "Device registered: {$d->description} (SN: {$d->serial_number})",
            'created_at' => $d->created_at,
        ];
    }

    // Latest fingerprint enrollments (templates)
    $fpts = FingerprintTemplate::orderBy('created_at', 'desc')->take(8)->get();
    foreach ($fpts as $f) {
        $items[] = [
            'type' => 'enrollment',
            'message' => "Fingerprint saved for {$f->matric_number} (finger id: {$f->finger_id})",
            'created_at' => $f->created_at,
        ];
    }

    // Latest raw logs (attendance log swipes)
    $raws = RawLog::orderBy('created_at', 'desc')->take(10)->get();
    foreach ($raws as $r) {
        $who = $r->matric_number ?? 'Unknown';
        $items[] = [
            'type' => 'log',
            'message' => "Attendance swipe: {$who} (device: {$r->device_serial})",
            'created_at' => $r->created_at,
        ];
    }

    // Sort combined items by created_at desc and limit to 10-12
    $sorted = collect($items)
        ->sortByDesc(function ($i) {
            return $i['created_at'] ? $i['created_at']->timestamp : 0;
        })
        ->take(12)
        ->values()
        ->map(function ($i) {
            return [
                'type' => $i['type'],
                'message' => $i['message'],
                'time' => Carbon::parse($i['created_at'])->diffForHumans(), // friendly time
                'timestamp' => $i['created_at']->toDateTimeString(),
            ];
        });

    return response()->json(['activities' => $sorted], 200);
}
}
