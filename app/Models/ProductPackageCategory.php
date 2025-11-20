<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Ramsey\Uuid\Uuid;

class ProductPackageCategory extends Model
{
  use HasFactory;

  protected $guarded = ['id'];

  public function getRouteKeyName() {
    return 'uuid';
  }

  protected static function booted() {
    static::creating(function ($item) {
      $item->uuid = Uuid::uuid4()->toString();
    });
  }

  public function productPackages() {
    return $this->hasMany(ProductPackage::class, 'product_package_category');
  }
}
