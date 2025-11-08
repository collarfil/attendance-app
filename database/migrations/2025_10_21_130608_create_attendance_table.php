<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')
                  ->constrained('course_sessions')
                  ->onDelete('cascade');
            $table->string('matric_number');
            $table->boolean('is_present')->default(true);
            $table->dateTime('attendance_date')->nullable();
            $table->timestamps();

            $table->unique(['session_id', 'matric_number']);
            $table->index('matric_number');
            $table->index('is_present');
        });
    }

    public function down()
    {
        Schema::dropIfExists('attendance');
    }
};