<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('shipments', function (Blueprint $table) { $table->decimal('destination_latitude',10,7)->nullable(); $table->decimal('destination_longitude',10,7)->nullable(); }); }
 public function down(): void { Schema::table('shipments', fn(Blueprint $table) => $table->dropColumn(['destination_latitude','destination_longitude'])); }
};
