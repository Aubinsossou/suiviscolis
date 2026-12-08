<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->timestamps();
        });
        Schema::create('partner_sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained()->restrictOnDelete();
            $table->string('name', 150);
            $table->string('website', 255)->nullable();
            $table->timestamps();
            $table->unique(['partner_id', 'name']);
        });
        Schema::table('shipments', function (Blueprint $table) {
            $table->string('source_type', 20)->nullable();
            $table->foreignId('partner_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('partner_site_id')->nullable()->constrained('partner_sites')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('partner_site_id');
            $table->dropConstrainedForeignId('partner_id');
            $table->dropColumn('source_type');
        });
        Schema::dropIfExists('partner_sites');
        Schema::dropIfExists('partners');
    }
};
