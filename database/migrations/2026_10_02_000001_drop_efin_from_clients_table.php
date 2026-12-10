<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hapus kolom EFIN dari tabel clients (tidak dipakai lagi).
     * Kolom npwp TIDAK diubah; hanya label di UI yang menjadi "NPWP/NIK".
     */
    public function up(): void
    {
        if (Schema::hasColumn('clients', 'efin')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->dropColumn('efin');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('clients', 'efin')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->string('efin', 15)->nullable()->after('npwp');
            });
        }
    }
};
