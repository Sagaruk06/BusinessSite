<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('website_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('generated_site_id')->constrained()->cascadeOnDelete();
            $table->string('key');
            $table->unsignedSmallInteger('position');
            $table->json('content');
            $table->boolean('is_user_edited')->default(false);
            $table->timestamps();
            $table->unique(['generated_site_id', 'key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('website_sections');
    }
};
