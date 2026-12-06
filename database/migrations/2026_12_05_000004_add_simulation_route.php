<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('shipments', function(Blueprint $table) { $table->json('route_geometry')->nullable(); $table->timestamp('simulation_started_at')->nullable(); $table->unsignedInteger('simulation_duration_seconds')->nullable(); }); }
 public function down(): void { Schema::table('shipments', fn(Blueprint $table) => $table->dropColumn(['route_geometry','simulation_started_at','simulation_duration_seconds'])); }
};
