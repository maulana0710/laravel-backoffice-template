<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Ramsey\Uuid\Uuid;

class Voucher extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected static function booted()
    {
        static::creating(function ($item) {
            $item->uuid = Uuid::uuid4()->toString();
        });
    }

    public function package()
    {
        return $this->belongsTo(ProductPackage::class, 'package');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer');
    }

    public function user_input()
    {
        return $this->belongsTo(User::class, 'input_id');
    }
}
