<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('shipments',function(Blueprint $table){$table->string('recipient_email')->nullable();$table->timestamp('dispatched_at')->nullable();$table->string('dispatch_email_status')->default('not_sent');$table->timestamp('dispatch_email_accepted_at')->nullable();}); }
 public function down(): void { Schema::table('shipments',fn(Blueprint $table)=>$table->dropColumn(['recipient_email','dispatched_at','dispatch_email_status','dispatch_email_accepted_at'])); }
};
