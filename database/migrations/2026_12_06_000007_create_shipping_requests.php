<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('shipping_requests',function(Blueprint $table){
  $table->id();$table->string('reference')->unique();$table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();$table->foreignId('shipment_id')->nullable()->unique()->constrained()->nullOnDelete();
  $table->string('sender_name',150);$table->string('sender_email',255);$table->string('sender_phone',40)->nullable();$table->string('sender_address',255);$table->string('sender_postal_code',20);$table->string('sender_city',100);$table->string('sender_country',100);
  $table->string('recipient_name',150);$table->string('recipient_email',255)->nullable();$table->string('recipient_phone',40)->nullable();$table->string('recipient_address',255);$table->string('recipient_postal_code',20);$table->string('recipient_city',100);$table->string('recipient_country',100);
  $table->string('contents',255);$table->decimal('weight_kg',8,2);$table->decimal('length_cm',8,2);$table->decimal('width_cm',8,2);$table->decimal('height_cm',8,2);$table->text('notes')->nullable();$table->string('status')->default('nouvelle');$table->timestamps();
 }); }
 public function down(): void {Schema::dropIfExists('shipping_requests');}
};
