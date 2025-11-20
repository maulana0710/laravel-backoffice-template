<?php

namespace App\Services;

use Illuminate\Support\Facades\Redis;

class UniqueCodeService
{
    public static function generate($bankId)
    {
        $tanggal = now()->format('Ymd');
        $key = "kodeunik:bank:{$bankId}:{$tanggal}";

        $counter = Redis::incr($key);

        if ($counter > 999) {
            Redis::set($key, 1);
            $counter = 1;
        }

        Redis::expire($key, 86400);

        return str_pad($counter, 3, '0', STR_PAD_LEFT);
    }
}
