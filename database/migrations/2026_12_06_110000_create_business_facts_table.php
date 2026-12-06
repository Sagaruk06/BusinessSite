<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_facts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('business_source_id')->nullable()->constrained()->nullOnDelete();
            $table->string('field');
            $table->text('value');
            $table->string('status')->default('candidate');
            $table->timestamps();
            $table->index(['business_id', 'field', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_facts');
    }
};
