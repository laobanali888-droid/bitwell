<?php

namespace App\Console\Commands;

use App\Models\InsideTradeBuy;
use App\Models\InsideTradeOrder;
use App\Models\InsideTradeSell;
use App\Models\UserWalletLog;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Redis;
use StingBo\Mengine\Core\Order;
use StingBo\Mengine\Services\MengineService;

class AutoPool extends Command
{

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'AutoPool';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '补充自动池';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
/*        $ms = new MengineService();
        $orders = InsideTradeBuy::query()
            ->whereIn("symbol", ["CD/USDT", "EC/USDT"])
            ->get()->toArray();

        foreach ($orders as $buy_order) {
            try {
                $uuid = $buy_order['user_id']; // 用户唯一标识
                $oid = $buy_order['order_no']; // 订单唯一标识
                $symbol = $buy_order["symbol"] == "EC/USDT" ? 'ec2usdt' : "cd2usdt"; // 交易对
                $transaction = "buy"; // 交易方向，buy/sell
                $price = $buy_order['entrust_price']; // 交易价格，会根据设置精度转化为整数
                $volume = $buy_order['amount'] - $buy_order['traded_amount']; // 交易数量，会根据设置精度转化为整数

                if ($volume > 0 && $price > 0) {
                    $order = new Order($uuid, $oid, $symbol, $transaction, $volume, $price);

                    $data = Redis::hGet($order->node_link, $order->node);

                    if ($buy_order["status"]==0||$buy_order["status"]==3){

                        if (!blank($data)){
                            $obj = unserialize($data);
                            $ms->deleteOrder($obj);
                        }
                    }else{
                        $obj = unserialize($data);

                        $trade_amount = InsideTradeOrder::query()
                            ->where("buy_order_no",$buy_order["order_no"])
                            ->selectRaw("sum(trade_amount) as trade_amount,sum(trade_money) as trade_money")
                            ->first();

                        if ($trade_amount){
                            $trade_amount = $trade_amount->toArray();

                            if ($trade_amount["trade_amount"]>0){
                                $update["traded_amount"] = $trade_amount["trade_amount"];
                                $update["traded_money"] = $trade_amount["trade_money"];

                                if ($update["traded_amount"]>=$buy_order['amount']){
                                    $trade_amount_data = InsideTradeOrder::query()
                                        ->where("buy_order_no",$buy_order["order_no"])
                                        ->get()->toArray();
                                    $trade_amount = 0;
                                    $trade_money = 0;
                                    foreach ($trade_amount_data as $item){
                                        $log = UserWalletLog::query()
                                            ->where("user_id",$item["buy_user_id"])
                                            ->where("rich_type","freeze_balance")
                                            ->where("coin_id",$item["quote_coin_id"])
                                            ->where("amount",-$item["trade_money"])
                                            ->first();
                                        if ($log){
                                            $trade_amount+=$item["trade_amount"];
                                            $trade_money+=$item["trade_money"];
                                        }
                                    }

                                    if ($update["traded_amount"]==$trade_amount){

                                        $update["traded_amount"] = $trade_amount;
                                        $update["traded_money"] = $trade_money;

                                        $update["status"] = 3;
                                    }else{
                                        $update["traded_amount"] = $trade_amount;
                                        $update["traded_money"] = $trade_money;
                                        $volume = $buy_order['amount']-$trade_amount;; // 交易数量，会根据设置精度转化为整数
                                        $order = new Order($uuid, $oid, $symbol, $transaction, $volume, $price);
                                        if (!blank($data)){
                                            $ms->deleteOrder($obj);
                                        }

//                                        $ms->pushQueue($order);
                                    }
//                                    InsideTradeBuy::query()->where("order_no",$buy_order["order_no"])->update($update);

                                }else{
                                    $volume = $buy_order['amount'] - $update["traded_amount"]; // 交易数量，会根据设置精度转化为整数
                                    $order = new Order($uuid, $oid, $symbol, $transaction, $volume, $price);

                                    if (!blank($data)){
                                        $ms->deleteOrder($obj);
                                    }

                                    $ms->pushQueue($order);
                                }

//                                InsideTradeBuy::query()->where("order_no",$buy_order["order_no"])->update($update);
                            }else{
                                if (!blank($data)) {
                                    if ($obj->volume != $order->volume) {
                                        $ms->deleteOrder($obj);

                                    }

                                }else{
                                    $ms->pushQueue($order);
                                }
                            }
                        }else{
                            $ms->pushQueue($order);
                        }


                    }

                }
//
            } catch (Exception $e) {
                $this->error($buy_order);

            }
        }


        $orders = InsideTradeSell::query()
            ->whereIn("symbol", ["CD/USDT", "EC/USDT"])
            ->get()->toArray();

        foreach ($orders as $buy_order) {
            try {
                $uuid = $buy_order['user_id']; // 用户唯一标识
                $oid = $buy_order['order_no']; // 订单唯一标识
                $symbol = $buy_order["symbol"] == "EC/USDT" ? 'ec2usdt' : "cd2usdt"; // 交易对
                $transaction = "sell"; // 交易方向，buy/sell
                $price = $buy_order['entrust_price']; // 交易价格，会根据设置精度转化为整数
                $volume = $buy_order['amount'] - $buy_order['traded_amount']; // 交易数量，会根据设置精度转化为整数

                if ($volume > 0 && $price > 0) {
                    $order = new Order($uuid, $oid, $symbol, $transaction, $volume, $price);

                    $data = Redis::hGet($order->node_link, $order->node);
                    if ($buy_order["status"] == 0 || $buy_order["status"] == 3) {
                        if (!blank($data)) {
                            $obj = unserialize($data);
                            $ms->deleteOrder($obj);
                        }
                    } else {
                        $obj = unserialize($data);

                        $trade_amount = InsideTradeOrder::query()
                            ->where("sell_order_no", $buy_order["order_no"])
                            ->selectRaw("sum(trade_amount) as trade_amount,sum(trade_money) as trade_money")
                            ->first();

                        if ($trade_amount) {
                            $trade_amount = $trade_amount->toArray();

                            if ($trade_amount["trade_amount"] > 0) {
                                $update["traded_amount"] = $trade_amount["trade_amount"];
                                $update["traded_money"] = $trade_amount["trade_money"];

                                if ($update["traded_amount"]>=$buy_order['amount']){
                                    $trade_amount_data = InsideTradeOrder::query()
                                        ->where("sell_order_no",$buy_order["order_no"])

                                        ->get()->toArray();
                                    $trade_amount = 0;
                                    $trade_money = 0;
                                    foreach ($trade_amount_data as $item){
                                        $log = UserWalletLog::query()
                                            ->where("user_id",$item["sell_user_id"])
                                            ->where("rich_type","freeze_balance")
                                            ->where("coin_id",$item["quote_coin_id"])
                                            ->where("amount",$item["trade_money"])
                                            ->first();
                                        if ($log){
                                            $trade_amount+=$item["trade_amount"];
                                            $trade_money+=$item["trade_money"];
                                        }
                                    }

                                    if ($update["traded_amount"]==$trade_amount){

                                        $update["traded_amount"] = $trade_amount;
                                        $update["traded_money"] = $trade_money;

                                        $update["status"] = 3;
                                    }else{
                                        $update["traded_amount"] = $trade_amount;
                                        $update["traded_money"] = $trade_money;
                                        $volume = $buy_order['amount']-$trade_amount;; // 交易数量，会根据设置精度转化为整数
                                        $order = new Order($uuid, $oid, $symbol, $transaction, $volume, $price);
                                        if (!blank($data)){
                                            $ms->deleteOrder($obj);
                                        }

                                        $ms->pushQueue($order);
                                    }
//                                    InsideTradeSell::query()->where("order_no",$buy_order["order_no"])->update($update);

                                }else{
                                    $volume = $buy_order['amount'] - $update["traded_amount"]; // 交易数量，会根据设置精度转化为整数
                                    $order = new Order($uuid, $oid, $symbol, $transaction, $volume, $price);

                                    if (!blank($data)){
                                        $ms->deleteOrder($obj);
                                    }

                                    $ms->pushQueue($order);
                                }

//                                InsideTradeSell::query()->where("order_no", $buy_order["order_no"])->update($update);
                            } else {
                                if (!blank($data)) {
                                    if ($obj->volume != $order->volume) {
                                        $ms->deleteOrder($obj);

                                    }

                                }else{
                                    $ms->pushQueue($order);
                                }
                            }
                        } else {
                            $ms->pushQueue($order);
                        }

                    }
                }

//
            } catch (Exception $e) {
                $this->error($buy_order);

            }
        }*/


    }



}
