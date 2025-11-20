<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Ramsey\Uuid\Uuid;

class Branch extends Model
{
    use HasFactory;
    protected $guarded = ['id'];


    protected static function booted()
    {
        static::creating(function ($item) {
            $item->uuid = Uuid::uuid4()->toString();
        });
    }

    public function stockProduct()
    {
        return $this->hasMany(StockProduct::class, 'branch_id');
    }

    public function users()
    {
        return $this->hasMany(User::class, 'branch');
    }

}
