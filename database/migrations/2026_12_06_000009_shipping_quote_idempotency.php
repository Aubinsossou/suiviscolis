<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {Schema::table('shipping_requests',fn(Blueprint $t)=>$t->uuid('quote_token')->nullable()->unique());}
 public function down(): void {Schema::table('shipping_requests',function(Blueprint $t){$t->dropUnique(['quote_token']);$t->dropColumn('quote_token');});}
};
