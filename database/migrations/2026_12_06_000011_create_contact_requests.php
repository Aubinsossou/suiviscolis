<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('contact_requests',function(Blueprint $table){ $table->id(); $table->string('type'); $table->string('name',150); $table->string('email'); $table->string('phone',40); $table->string('company',150)->nullable(); $table->string('subject',150); $table->text('message'); $table->string('status')->default('nouveau'); $table->timestamps(); }); }
 public function down(): void { Schema::dropIfExists('contact_requests'); }
};
