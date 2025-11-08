<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('course_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('course_code');
            $table->dateTime('start_time');
            $table->dateTime('end_time');
            $table->json('authorized_devices')->nullable();
            $table->timestamps();

            $table->index('start_time');
            $table->index('end_time');
            $table->index('course_code');
        });
    }

    public function down()
    {
        Schema::dropIfExists('course_sessions');
    }
};