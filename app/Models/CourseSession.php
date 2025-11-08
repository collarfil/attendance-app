<?php
namespace App\Models;


use Illuminate\Database\Eloquent\Model;


class CourseSession extends Model
{
protected $fillable = ['course_code', 'start_time', 'end_time', 'authorized_devices'];


protected $casts = [
'start_time' => 'datetime',
'end_time' => 'datetime',
'authorized_devices' => 'array',
];


public function attendance()
{
return $this->hasMany(Attendance::class, 'session_id');
}
}