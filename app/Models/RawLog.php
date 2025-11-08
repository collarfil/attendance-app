<?php
namespace App\Models;


use Illuminate\Database\Eloquent\Model;


class RawLog extends Model
{
protected $fillable = ['device_serial', 'matric_number', 'log_timestamp', 'is_processed', 'meta'];


protected $casts = [
'log_timestamp' => 'datetime',
'is_processed' => 'boolean',
'meta' => 'array',
];


public function device()
{
return $this->belongsTo(Device::class, 'device_serial', 'serial_number');
}
}