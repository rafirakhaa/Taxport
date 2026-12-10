<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * parent_id = folder induk. NULL berarti folder utama (root).
     * Jika folder induk dihapus, baris sub-foldernya ikut terhapus oleh database.
     * (File fisik dibersihkan oleh event deleting di model ArchiveFolder.)
     */
    public function up(): void
    {
        Schema::table('archive_folders', function (Blueprint $table) {
            $table->foreignId('parent_id')
                ->nullable()
                ->after('client_id')
                ->constrained('archive_folders')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('archive_folders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
        });
    }
};
