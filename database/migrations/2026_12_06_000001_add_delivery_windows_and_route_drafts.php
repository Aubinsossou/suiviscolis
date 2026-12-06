<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('shipments', function(Blueprint $table) { $table->date('pickup_date')->nullable(); $table->unsignedSmallInteger('delivery_min_days')->default(1); $table->unsignedSmallInteger('delivery_max_days')->default(3); $table->json('draft_route_geometry')->nullable(); $table->unsignedInteger('draft_route_seconds')->nullable(); $table->decimal('draft_destination_latitude',10,7)->nullable(); $table->decimal('draft_destination_longitude',10,7)->nullable(); }); }
 public function down(): void { Schema::table('shipments', fn(Blueprint $table) => $table->dropColumn(['pickup_date','delivery_min_days','delivery_max_days','draft_route_geometry','draft_route_seconds','draft_destination_latitude','draft_destination_longitude'])); }
};
