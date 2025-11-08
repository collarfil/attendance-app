<?php
namespace App\Models;


use Illuminate\Database\Eloquent\Model;


class Attendance extends Model
{
protected $table = 'attendance';


protected $fillable = ['session_id', 'matric_number', 'is_present', 'attendance_date'];



public function session()
{
return $this->belongsTo(CourseSession::class, 'session_id');
}
}