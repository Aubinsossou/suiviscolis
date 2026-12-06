<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('shipping_requests',function(Blueprint $table){ $table->timestamp('paid_at')->nullable(); $table->foreignId('paid_recorded_by')->nullable()->constrained('users')->nullOnDelete(); }); }
 public function down(): void { Schema::table('shipping_requests',function(Blueprint $table){ $table->dropConstrainedForeignId('paid_recorded_by'); $table->dropColumn('paid_at'); }); }
};
