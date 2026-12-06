<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('delivery_reports', function(Blueprint $table) { $table->id(); $table->foreignId('shipment_id')->constrained()->cascadeOnDelete(); $table->string('email'); $table->text('message'); $table->string('status')->default('nouveau'); $table->timestamps(); }); }
 public function down(): void { Schema::dropIfExists('delivery_reports'); }
};
