<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Ramsey\Uuid\Uuid;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    use HasFactory;

    protected $guarded = ['id'];
    public $guard_name = 'api';

  protected static function booted() {
    static::creating(function ($item) {
      $item->uuid = Uuid::uuid4()->toString();
    });
  }
}
