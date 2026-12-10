<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archive_folders', function (Blueprint $table) {
            $table->id();
            // Jenis archive: spt | legalitas | identitas
            $table->string('type', 20)->index();
            $table->string('name');
            // Opsional: kaitkan folder ke klien. Jika klien dihapus, folder tetap ada.
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archive_folders');
    }
};
