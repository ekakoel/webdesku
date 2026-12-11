<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tautan Terkait: daftar link yang dikelola aparat dan tampil sebagai
     * submenu dropdown "Tautan Terkait" pada header website publik.
     *
     * Tanpa village_id: satu deployment Webdesku = satu desa.
     */
    public function up(): void
    {
        Schema::create('related_links', function (Blueprint $table) {
            $table->id();
            $table->string('label', 60);
            $table->string('url', 500);
            $table->boolean('open_in_new_tab')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('related_links');
    }
};
