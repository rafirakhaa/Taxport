<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CoretaxAccount extends Model
{
    use HasFactory;

    protected $guarded = [];

    // CATATAN: sengaja TIDAK memakai $hidden untuk password.
    // Filament mengisi form Edit/View lewat attributesToArray(), yang melewati
    // atribut $hidden, sehingga field password akan tampil kosong.
    // Password tetap aman karena terenkripsi di database dan tidak ditampilkan di tabel.

    protected function casts(): array
    {
        return [
            // Dienkripsi otomatis saat disimpan, didekripsi otomatis saat dibaca
            'password' => 'encrypted',
            'certificate_passphrase' => 'encrypted',
        ];
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
