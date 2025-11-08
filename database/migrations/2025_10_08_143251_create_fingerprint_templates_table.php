<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('fingerprint_templates', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('matric_number');
            $table->unsignedSmallInteger('finger_id'); // 0-9
            
            // FIX: Use 'binary' for maximum compatibility for raw BLOB data.
            $table->binary('template_data'); 
            
            // FIX: Removed the unnecessary conditional check and the '->after()' 
            // call, as column order is implicit in Schema::create.
            $table->string('device_serial')->nullable();
            
            $table->timestamps();
            $table->unique(['matric_number', 'finger_id']);

        });
    }

    public function down()
    {
        Schema::dropIfExists('fingerprint_templates');
    }
};
