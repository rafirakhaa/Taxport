<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archive_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('archive_folder_id')->constrained()->cascadeOnDelete();
            $table->string('name');                       // nama asli file (untuk ditampilkan/diunduh)
            $table->string('path');                       // lokasi file di storage (disk private)
            $table->unsignedBigInteger('size')->default(0); // ukuran dalam byte
            $table->string('mime_type')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archive_files');
    }
};
