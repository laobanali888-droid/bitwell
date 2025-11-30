<?php

namespace App\Console\Commands;

use App\Models\DataCD;
use App\Models\DataTkb;
use App\Models\InsideTradeBuy;
use App\Models\InsideTradeOrder;
use App\Models\InsideTradeSell;
use App\Models\User;
use App\Models\UserWallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Console\Command;
use StingBo\Mengine\Services\MengineService;

class Order extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'Orders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '订单';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }
    public function handle(){

        $maker_fee_rate = get_setting_value('maker_fee_rate', 'exchange', 0.002); //交易手续费比率
        $taker_fee_rate = get_setting_value('taker_fee_rate', 'exchange', 0.002); //交易手续费比率
        $ms = new MengineService();
        while(true){
            $data =Redis::hgetall("order");
            foreach ($data as $k=>$value) {
                $order = json_decode($value,1);
                DB::beginTransaction();
                try {
                    $volume = $order["volume"]/100000000;

                    $buyorder = InsideTradeBuy::where('order_no',$order["buy"])->first();

                    $sellorder = InsideTradeSell::where('order_no',$order["sell"])->first();

                    if ($buyorder&&$sellorder){
                        $buyorder = $buyorder->toArray();
                        $sellorder = $sellorder->toArray();

                        $uuid = $buyorder['user_id']; // 用户唯一标识
                        $oid = $buyorder['order_no']; // 订单唯一标识
                        $symbol = $buyorder["symbol"] == "EC/USDT" ? 'ec2usdt' : "cd2usdt"; // 交易对
                        $transaction = "buy"; // 交易方向，buy/sell
                        $price = $buyorder['entrust_price']; // 交易价格，会根据设置精度转化为整数
                        $ms_volume = $buyorder['amount'] - $buyorder['traded_amount']; // 交易数量，会根据设置精度转化为整数
                        $ms_buy_order = new \StingBo\Mengine\Core\Order($uuid, $oid, $symbol, $transaction, $ms_volume>1?$ms_volume:100, $price);

                        $uuid = $sellorder['user_id']; // 用户唯一标识
                        $oid = $sellorder['order_no']; // 订单唯一标识
                        $symbol = $sellorder["symbol"] == "EC/USDT" ? 'ec2usdt' : "cd2usdt"; // 交易对
                        $transaction = "sell"; // 交易方向，buy/sell
                        $price = $sellorder['entrust_price']; // 交易价格，会根据设置精度转化为整数
                        $ms_volume = $sellorder['amount'] - $sellorder['traded_amount']; // 交易数量，会根据设置精度转化为整数

                        $ms_sell_order = new \StingBo\Mengine\Core\Order($uuid, $oid, $symbol, $transaction, $ms_volume>1?$ms_volume:100, $price);

                        $unit_price = min($buyorder['entrust_price'], $sellorder['entrust_price']); //成交价
                        $surplus_amount =  $buyorder["surplus_amount"]-$volume;
                        $exchange_money = PriceCalculate($volume, '*', $unit_price, 5);
                        echo "buy {$order["buy"]} sell {$order["sell"]}  volume {$volume}  单价 $unit_price  总价 $exchange_money\n";


                        $buy_user = User::query()->find($buyorder['user_id']);
                        $wallet = UserWallet::query()->where(['user_id' => $buyorder["user_id"], 'coin_id' => $buyorder['quote_coin_id']])->first();
                        $balance = $wallet->freeze_balance;

                        if ($buyorder["status"]==0||$buyorder["status"]==3){
                            $data = Redis::hGet($ms_buy_order->node_link, $ms_buy_order->node);
                            if (!blank($data)){
                                $obj = unserialize($data);
                                $ms->deleteOrder($obj);
                            }
                            $data = Redis::hGet($ms_sell_order->node_link, $ms_sell_order->node);
                            if (!blank($data)){
                                $obj = unserialize($data);
                                $ms->deleteOrder($obj);
                            }

                            $ms->pushQueue($ms_sell_order);

                            Redis::hdel("order", $k);
                            break;
                        }

                        if ($sellorder["status"]==0||$sellorder["status"]==3){
                            $data = Redis::hGet($ms_buy_order->node_link, $ms_buy_order->node);
                            if (!blank($data)){
                                $obj = unserialize($data);
                                $ms->deleteOrder($obj);
                            }
                            $data = Redis::hGet($ms_sell_order->node_link, $ms_sell_order->node);
                            if (!blank($data)){
                                $obj = unserialize($data);
                                $ms->deleteOrder($obj);
                            }
                            $ms->pushQueue($ms_buy_order);

                            Redis::hdel("order", $k);
                            break;
                        }

                        if ($balance<$exchange_money){
                            echo "冻结 {$balance} 价格 {$exchange_money} ";
                            $return_money = $buyorder['money'] - $buyorder['traded_money'];
                            if ($balance>=$return_money){
                                $buy_user->update_wallet_and_log($buyorder['quote_coin_id'], 'usable_balance', $return_money, UserWallet::asset_account, 'cancel_entrust');
                                $buy_user->update_wallet_and_log($buyorder['quote_coin_id'], 'freeze_balance', -$return_money, UserWallet::asset_account, 'cancel_entrust');
                            }
                            $ms->pushQueue($ms_sell_order);
                            $res = InsideTradeBuy::where('order_no',$order["buy"])->update([
                                'status' => 0,
                                'cancel_time' => time(),
                            ]);
                            Redis::hdel("order", $k);
                            DB::commit();
                            break;
                        }

                        $buy["traded_amount"]=$buyorder["traded_amount"]+$volume;
                        $buy["traded_money"]=$buyorder["traded_money"]+$exchange_money;






                        $sell_user = User::query()->find($sellorder['user_id']);
                        $sell["traded_amount"] = $sellorder["traded_amount"]+$volume;
                        $sell["traded_money"] = $sellorder["traded_money"]+$exchange_money;

                        if ($sellorder["amount"]==$sell["traded_amount"]){
                            $sell["status"] = InsideTradeBuy::status_completed;
                        }else{
                            $sell["status"] = InsideTradeBuy::status_trading;
                        }
                        InsideTradeSell::where('id',$sellorder['id'])->update($sell);


                        $buy_fee = PriceCalculate($volume, '*', $taker_fee_rate, 5);
                        $sell_fee = PriceCalculate($volume, '*', $maker_fee_rate, 5);
                        //增加委托成交匹配记录
                        InsideTradeOrder::query()->create([
                            'buy_order_no' => $buyorder['order_no'],
                            'sell_order_no' => $sellorder['order_no'],
                            'buy_id' => $buyorder['id'],
                            'sell_id' => $sellorder['id'],
                            'buy_user_id' => $buyorder['user_id'],
                            'sell_user_id' => $sellorder['user_id'],
                            'unit_price' => $unit_price,
                            'symbol' => $buyorder['symbol'],
                            'quote_coin_id' => $buyorder['quote_coin_id'],
                            'base_coin_id' => $buyorder['base_coin_id'],
                            'trade_amount' => $volume,
                            'trade_money' => $exchange_money,
                            'trade_buy_fee' => $buy_fee,
                            'trade_sell_fee' => $sell_fee,
                        ]);


                        //买家得到base_coin_id 扣除quote_coin_id
                        $buy_user->update_wallet_and_log($buyorder['quote_coin_id'], 'freeze_balance', -$exchange_money, UserWallet::asset_account, 'entrust_exchange');
                        $buy_user->update_wallet_and_log($buyorder['base_coin_id'], 'usable_balance', $volume - $buy_fee, UserWallet::asset_account, 'entrust_exchange');
//
//                      //卖家得到quote_coin_id 扣除base_coin_id
                        $sell_user->update_wallet_and_log($buyorder['quote_coin_id'], 'usable_balance', $exchange_money - $sell_fee, UserWallet::asset_account, 'entrust_exchange');
                        $sell_user->update_wallet_and_log($buyorder['base_coin_id'], 'freeze_balance', -$volume, UserWallet::asset_account, 'entrust_exchange');

                        if ($surplus_amount==0){
                            $buy["status"] = InsideTradeBuy::status_completed;
                            if (($entrust_surplus_money = $buyorder['money'] - $buy["traded_money"]) > 0) {
                                //买家多余冻结余额返还
                                $buy_user->update_wallet_and_log($buyorder['quote_coin_id'], 'usable_balance', $entrust_surplus_money, UserWallet::asset_account, 'entrust_exchange');
                                $buy_user->update_wallet_and_log($buyorder['quote_coin_id'], 'freeze_balance', -$entrust_surplus_money, UserWallet::asset_account, 'entrust_exchange');
                            }
                        }else{
                            $buy["status"] = InsideTradeBuy::status_trading;
                        }
                        InsideTradeBuy::where('id',$buyorder['id'])->update($buy);


                        echo "完成 buy {$order["buy"]} sell {$order["sell"]}  volume {$volume}  单价 $unit_price  总价 $exchange_money\n";
                        DB::commit();
                        Redis::hdel("order", $k);
                    }

                }catch (Exception $e){
                    info("err",$e);
                    DB::rollBack();
                }


            }
            sleep(5);
        }

    }


}
