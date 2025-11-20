<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderHead extends Model
{
    protected $guarded = ['id'];

    public function productPackages()
    {
        return $this->belongsTo(ProductPackage::class, 'product_package');
    }
    
    public function orderDetails()
    {
        return $this->hasMany(OrderDetail::class, 'order_head_id');
    }
}
