<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderDeliveryHead extends Model {
  protected $guarded = ['id'];

  public function branch() {
    return $this->belongsTo(Branch::class, 'branch_id');
  }

  public function orderDeliveryDetails() {
    return $this->hasMany(OrderDeliveryDetail::class, 'production_code', 'production_code');
  }
}
