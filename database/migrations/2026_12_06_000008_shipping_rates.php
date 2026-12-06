<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('shipping_rates',function(Blueprint $t){$t->id();$t->string('name',100);$t->char('destination_country',2);$t->decimal('min_weight_kg',8,2);$t->decimal('max_weight_kg',8,2);$t->decimal('max_length_cm',8,2);$t->decimal('max_width_cm',8,2);$t->decimal('max_height_cm',8,2);$t->unsignedInteger('price_cents');$t->string('tax_type',3);$t->boolean('active')->default(true);$t->timestamps();});
  Schema::table('shipping_requests',function(Blueprint $t){$t->foreignId('rate_id')->nullable()->constrained('shipping_rates')->nullOnDelete();$t->unsignedInteger('price_cents')->nullable();$t->string('tax_type',3)->nullable();$t->string('rate_name',100)->nullable();});
 }
 public function down(): void {Schema::table('shipping_requests',function(Blueprint $t){$t->dropConstrainedForeignId('rate_id');$t->dropColumn(['price_cents','tax_type','rate_name']);});Schema::dropIfExists('shipping_rates');}
};
