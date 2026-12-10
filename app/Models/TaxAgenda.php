<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxAgenda extends Model
{
    protected $table = 'tax_agendas';

    // Batasi kolom yang dapat diisi dari data yang disiapkan widget.
    protected $fillable = ['title', 'due_date', 'client_id', 'completed'];

    protected function casts(): array
    {
        return ['completed' => 'boolean'];
    }

    // Agenda kantor boleh berdiri sendiri. Klien yang terhubung ditampilkan pada daftar agenda.
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
