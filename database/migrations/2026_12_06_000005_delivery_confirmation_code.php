<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {Schema::table('shipments',fn(Blueprint $t)=>$t->string('delivery_code_hash')->nullable());Schema::table('delivery_proofs',fn(Blueprint $t)=>$t->string('verification_method')->default('non_verifie'));}
 public function down(): void {Schema::table('delivery_proofs',fn(Blueprint $t)=>$t->dropColumn('verification_method'));Schema::table('shipments',fn(Blueprint $t)=>$t->dropColumn('delivery_code_hash'));}
};
