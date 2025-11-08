<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('raw_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('device_serial');
            $table->string('matric_number')->nullable();
            $table->dateTime('log_timestamp');
            $table->boolean('is_processed')->default(false);
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index('device_serial');
            $table->index('matric_number');
            $table->index('is_processed');
            $table->index('log_timestamp');
        });
    }

    public function down()
    {
        Schema::dropIfExists('raw_logs');
    }
};