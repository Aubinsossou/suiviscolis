<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {Schema::table('shipping_rates',fn(Blueprint $t)=>$t->char('origin_country',2)->default('DE'));}
 public function down(): void {Schema::table('shipping_rates',fn(Blueprint $t)=>$t->dropColumn('origin_country'));}
};
