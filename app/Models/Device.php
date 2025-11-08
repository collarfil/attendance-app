<?php
namespace App\Models;


use Illuminate\Database\Eloquent\Model;


class Device extends Model
{
protected $fillable = ['serial_number', 'description', 'college_label'];


public function rawLogs()
{
return $this->hasMany(RawLog::class, 'device_serial', 'serial_number');
}
}