<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Ramsey\Uuid\Uuid;

class Product extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function ProductCategory()
    {
        return $this->belongsTo(ProductCategory::class, 'product_category');
    }

    public function stockProduct()
    {
        return $this->hasMany(StockProduct::class, 'product_id','id');
    }

    protected static function booted()
    {
        static::creating(function ($item) {
            $item->uuid = Uuid::uuid4()->toString();
        });
    }

    public function getImageAttribute($value)
    {
        return $value ? url('storage/' . $value) : null;
    }
}
