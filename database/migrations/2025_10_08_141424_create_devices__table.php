<?php


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;


return new class extends Migration {
public function up()
{
Schema::create('devices', function (Blueprint $table) {
$table->bigIncrements('id');
$table->string('serial_number')->unique();
$table->string('description')->nullable();
$table->string('college_label')->nullable();
$table->timestamps();
});
}


public function down()
{
Schema::dropIfExists('devices');
}
};