<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('users', fn(Blueprint $table) => $table->boolean('is_admin')->default(false));
  Schema::create('shipments', function(Blueprint $table) { $table->id(); $table->string('tracking_number')->unique(); $table->string('carrier'); $table->string('origin'); $table->string('destination'); $table->string('status'); $table->date('estimated_delivery')->nullable(); $table->decimal('latitude', 10, 7)->nullable(); $table->decimal('longitude', 10, 7)->nullable(); $table->boolean('simulated')->default(true); $table->timestamps(); });
  Schema::create('shipment_events', function(Blueprint $table) { $table->id(); $table->foreignId('shipment_id')->constrained()->cascadeOnDelete(); $table->string('status'); $table->string('description'); $table->timestamp('occurred_at'); $table->timestamps(); });
 }
 public function down(): void { Schema::dropIfExists('shipment_events'); Schema::dropIfExists('shipments'); Schema::table('users', fn(Blueprint $table) => $table->dropColumn('is_admin')); }
};
