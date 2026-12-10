<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_agendas', function (Blueprint $table) {
            $table->id();
            // Penghapusan klien melepas relasinya agar agenda tetap tercatat.
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 160);
            // Indeks dipakai saat mencari agenda menurut tanggal atau rentang satu bulan.
            $table->date('due_date')->index();
            $table->boolean('completed')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_agendas');
    }
};
