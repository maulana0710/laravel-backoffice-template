<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderDeliveryDetail extends Model {
  protected $guarded = ['id'];

  public function orderDeliveryHead() {
    return $this->belongsTo(OrderDeliveryHead::class, 'production_code');
  }

  public function packages() {
    return $this->belongsTo(ProductPackage::class, 'product_package');
  }

  public function customers() {
    return $this->belongsTo(Customer::class, 'customer');
  }
}
