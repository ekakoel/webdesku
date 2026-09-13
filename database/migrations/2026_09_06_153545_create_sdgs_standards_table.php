<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sdgs_standards', function (Blueprint $table) {
            $table->id();
            $table->string('code', 100);
            $table->string('version', 100);
            $table->string('name');
            $table->string('authority');
            $table->string('authority_reference', 255)->nullable();
            $table->string('reference_url', 2048)->nullable();
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->string('metadata_status', 30)->default('incomplete');
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();

            $table->unique(['code', 'version'], 'sdgs_standards_code_version_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sdgs_standards');
    }
};
