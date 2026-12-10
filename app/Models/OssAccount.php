<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OssAccount extends Model
{
    use HasFactory;

    protected $guarded = [];

    // Lihat catatan di CoretaxAccount: tidak memakai $hidden agar form Edit/View terisi.

    protected function casts(): array
    {
        return [
            'password' => 'encrypted',
        ];
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
