<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('shipments',fn(Blueprint $t)=>$t->boolean('status_notifications')->default(false)); Schema::create('delivery_requests',function(Blueprint $t){$t->id();$t->foreignId('shipment_id')->constrained()->cascadeOnDelete();$t->string('type');$t->date('requested_date')->nullable();$t->text('message');$t->string('status')->default('nouveau');$t->timestamps();});Schema::create('notification_logs',function(Blueprint $t){$t->id();$t->foreignId('shipment_id')->constrained()->cascadeOnDelete();$t->string('event');$t->string('status');$t->timestamps();}); }
 public function down(): void {Schema::dropIfExists('notification_logs');Schema::dropIfExists('delivery_requests');Schema::table('shipments',fn(Blueprint $t)=>$t->dropColumn('status_notifications'));}
};
