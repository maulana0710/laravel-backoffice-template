<?php

namespace App\Models;

use Ramsey\Uuid\Uuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    public function Product()
    {
        return $this->belongsTo(Product::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer');
    }

    public function customerAddress()
    {
        return $this->belongsTo(CustomerAddress::class, 'address_id');
    }

    protected static function booted()
    {
        static::creating(function ($item) {
            $item->uuid = Uuid::uuid4()->toString();
        });
    }

    public function orderPackage()
    {
        return $this->hasMany(OrderHead::class, 'order_id');
    }

    public function payment_method()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method');
    }

    public function deliveryMethod()
    {
        return $this->belongsTo(DeliveryMethod::class, 'delivery_method');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch');
    }

    public function created_by()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
