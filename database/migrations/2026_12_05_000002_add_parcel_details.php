<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('shipments', function (Blueprint $table) { $table->string('parcel_name')->nullable(); $table->timestamp('estimated_arrival_at')->nullable(); }); }
 public function down(): void { Schema::table('shipments', function (Blueprint $table) { $table->dropColumn(['parcel_name', 'estimated_arrival_at']); }); }
};
