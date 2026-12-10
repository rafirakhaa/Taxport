<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
  use HasFactory;

    protected $guarded = [];

    public function coretaxAccounts()
    {
        return $this->hasMany(CoretaxAccount::class);
    }

    public function ossAccounts()
    {
        return $this->hasMany(OssAccount::class);
    }
}
