<?php
namespace App\Models;


use Illuminate\Database\Eloquent\Model;


class FingerprintTemplate extends Model
{
protected $fillable = ['matric_number', 'finger_id', 'template_data', 'device_serial'];


// No relationships here unless you have a Student model
public function device()
{
    return $this->belongsTo(Device::class, 'device_serial', 'serial_number');
}
}

