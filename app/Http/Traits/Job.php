<?php


namespace App\Http\Traits;


use App\Jobs\RuZhang;
use App\Jobs\TestRedis;

trait Job
{
    public function Ruzhang($create)
    {
        RuZhang::dispatch($create)->delay(now()->addSeconds($create['running_time']))->onQueue('RuZhang');//USDT入账后归集
    }

    public function Ruzhangss($create)
    {
        RuZhang::dispatch($create)->delay(now()->addSeconds($create['running_time']))->onQueue('RuZhang');//USDT入账后归集
    }
}
