<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coretax_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('coretax_id');
            // TEXT karena berisi data terenkripsi (cast 'encrypted' di model)
            $table->text('password');
            $table->text('certificate_passphrase');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coretax_accounts');
    }
};
