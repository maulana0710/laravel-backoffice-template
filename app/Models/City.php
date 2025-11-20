<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class City extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    public function province()
    {
        return $this->belongsTo(Province::class, 'province');
    }

    public function districts()
    {
        return $this->hasMany(District::class, 'city'); // Ensure correct foreign key
    }
}
