<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('delivery_proof_notifications',function(Blueprint $table){$table->id();$table->foreignId('shipment_id')->constrained()->cascadeOnDelete();$table->string('audience',20);$table->string('recipient')->nullable();$table->string('status')->default('pending');$table->timestamps();$table->unique(['shipment_id','audience']);}); }
 public function down(): void {Schema::dropIfExists('delivery_proof_notifications');}
};
