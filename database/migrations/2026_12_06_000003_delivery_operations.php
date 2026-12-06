<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('users',function(Blueprint $t){$t->string('role')->default('customer');});
  Schema::table('shipments',function(Blueprint $t){$t->string('postal_code_hash')->nullable();$t->foreignId('driver_id')->nullable()->constrained('users')->nullOnDelete();});
  Schema::table('shipment_events',function(Blueprint $t){$t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();});
  Schema::create('delivery_proofs',function(Blueprint $t){$t->id();$t->foreignId('shipment_id')->unique()->constrained()->cascadeOnDelete();$t->foreignId('driver_id')->constrained('users');$t->string('recipient_name');$t->timestamp('delivered_at');$t->text('note')->nullable();$t->timestamps();});
 }
 public function down(): void { Schema::dropIfExists('delivery_proofs');Schema::table('shipment_events',fn(Blueprint $t)=>$t->dropConstrainedForeignId('actor_id'));Schema::table('shipments',function(Blueprint $t){$t->dropConstrainedForeignId('driver_id');$t->dropColumn('postal_code_hash');});Schema::table('users',fn(Blueprint $t)=>$t->dropColumn('role')); }
};
