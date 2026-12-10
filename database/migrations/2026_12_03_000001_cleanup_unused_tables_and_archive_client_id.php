<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pembersihan skema:
 * - tabel client_projects dan services sudah tidak dipakai
 * - folder arsip tidak lagi dikaitkan ke klien (struktur folder bebas, seperti Google Drive)
 */
return new class extends Migration
{
    public function up(): void
    {
        // client_projects punya foreign key ke services, jadi dihapus lebih dulu
        Schema::dropIfExists('client_projects');
        Schema::dropIfExists('services');

        if (Schema::hasColumn('archive_folders', 'client_id')) {
            Schema::table('archive_folders', function (Blueprint $table) {
                $table->dropConstrainedForeignId('client_id');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('archive_folders', 'client_id')) {
            Schema::table('archive_folders', function (Blueprint $table) {
                $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            });
        }
        // Tabel services dan client_projects sengaja tidak dibuat ulang (sudah tidak dipakai).
    }
};
