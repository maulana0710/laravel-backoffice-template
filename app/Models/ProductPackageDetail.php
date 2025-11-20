<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductPackageDetail extends Model
{
  protected $guarded = ['id'];

  public function productPackage() {
    return $this->belongsTo(ProductPackage::class);
  }

  public function product() {
    return $this->belongsTo(Product::class);
  }
}
