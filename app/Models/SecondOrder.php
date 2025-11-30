<?php
/*
 * @Descripttion: 
 * @version: 
 * @Author: GuaPi
 * @Date: 2021-07-29 10:40:49
 * @LastEditors: GuaPi
 * @LastEditTime: 2021-08-23 11:57:39
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SecondOrder extends Model
{
    //public $timestamps = FALSE;
    protected $table = 'second_order';
    protected $fillable = ['close_status', 'result_status', 'control_status', 'close_price', 'profit', "begin_time", "expire_time", "symbol_cache_key", "updated_at"];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    //InsideTradePair
    public function tradepair()
    {
        return $this->belongsTo(InsideTradePair::class, 'trade_pair_id', 'pair_id');
    }

    public function contractpair()
    {
        return $this->belongsTo(ContractPair::class, 'trade_pair_id', 'id');
    }

    public function second()
    {
        return $this->belongsTo(SecondConfig::class, 'second_id', 'id');
    }


    public function user_config()
    {
        return $this->belongsTo(SecondUser::class, 'user_id', 'user_id');
    }

//    public function getCreatedAtAttribute($value)
//    {
//        return Carbon::createFromTimestamp(strtotime($value))
//            ->timezone(config('app.timezone'))
//            ->toDateTimeString();
//
////        return Carbon::parse($value)->setTimezone('America/Los_Angeles')->toDateTimeString();
//
//
//    }
//
//    public function getUpdatedAtAttribute($value)
//    {
//        return Carbon::createFromTimestamp(strtotime($value))
//            ->timezone(config('app.timezone'))
//            ->toDateTimeString();
//    }

}
