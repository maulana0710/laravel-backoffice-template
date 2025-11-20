<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Ramsey\Uuid\Uuid;

class CustomerAddress extends Model
{
  use HasFactory, SoftDeletes;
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

  public function customer()
  {
    return $this->belongsTo(Customer::class, 'customer');
  }

  public function province()
  {
    return $this->belongsTo(Province::class, 'province_id');
  }

  public function city()
  {
    return $this->belongsTo(City::class, 'city_id');
  }

  public function district()
  {
    return $this->belongsTo(District::class, 'district_id');
  }

  public function village()
  {
    return $this->belongsTo(Village::class, 'village_id');
  }
}
