<?php

namespace App\Console\Commands;

use App\Models\SecondOrder;
use App\Models\SecondUser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SecondSettle extends Command
{
    protected $signature = 'SecondSettle';
    protected $description = '秒合约结算';
    public function __construct()
    {
        parent::__construct();
    }

    public function handle(){
        $now = time();
        $orderList = SecondOrder::query()
            ->with(["user","second"])
            ->where()
            ->where('close_status', 1)
            ->orderBy('id', 'desc')
            ->get();
        foreach($orderList as &$order){
            $user = $order->user;
            $cd = Cache::store('redis')->get($order->symbol_cache_key);
            $orderprofit_rate =$order->second->profit_rate;
            $offset = $this->randomFloat(0.1010,1.9090);
            $close_price = $cd["close"];
            if($user->result_status==0) {
                $order->close_price = $close_price;
                if($order->expected == 1 && $order->close_price > $order-> order_price) {
                    $order->result_status = 1;
                    $order->profit = $orderprofit_rate/100*$order->amount;
                }elseif ($order->expected == 0 && $order->close_price < $order-> order_price) {
                    $order->result_status = 1;
                    $order->profit = $orderprofit_rate/100*$order->amount;
                }else{
                    $order->result_status = 2;
                    $order->profit = -$orderprofit_rate/100*$order->amount;
                }
            } elseif($user->result_status==1 ) {
                $order->result_status = 1;
                $order->control_status = 1;
                $order->profit = $orderprofit_rate/100*$order->amount;
                if($order->expected == 1) {
                    $order->close_price = $order-> order_price+$offset;
                }elseif ($order->expected == 0 ) {
                    $order->close_price = $order-> order_price-$offset;
                }
            } elseif($user->result_status==2) {
                $order->result_status = 2;
                $order->control_status = 2;
                $order->profit = -$orderprofit_rate/100*$order->amount;
                if($order->expected == 1) {
                    $order->close_price = $order-> order_price-$offset;
                }elseif ($order->expected == 0 ) {
                    $order->close_price = $order-> order_price+$offset;
                }
            }
            $order->close_status = 0;

            $order->save();
        }

    }

    public function randomFloat($min = 0, $max = 1) {
        $num = $min + mt_rand() / mt_getrandmax() * ($max - $min);
        return sprintf("%.2f",$num);
    }
}