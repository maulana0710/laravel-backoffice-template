<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Ramsey\Uuid\Uuid;

class ProductPackage extends Model
{
  use HasFactory;

  protected $guarded = ['id'];

  public function getRouteKeyName()
  {
    return 'uuid';
  }

  protected static function booted()
  {
    static::creating(function ($item) {
      $item->uuid = Uuid::uuid4()->toString();
    });
  }

  public function productPackageDetails()
  {
    return $this->hasMany(ProductPackageDetail::class, 'product_package_id');
  }

  public function productPackageCategories()
  {
    return $this->belongsTo(ProductPackageCategory::class, 'product_package_category');
  }

  public function getImageAttribute($value)
  {
    $storageUrl = env('STORAGE_URL', url('storage'));
    return $value ? $storageUrl . '/' . $value : null;
  }
}
