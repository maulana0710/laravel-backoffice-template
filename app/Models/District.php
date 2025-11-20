<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class District extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    public function city()
    {
        return $this->belongsTo(City::class, 'city');
    }

    public function villages()
    {
        return $this->hasMany(Village::class, 'district'); // Ensure correct foreign key
    }
}
