<?php
/*
 * @Descripttion:
 * @version:
 * @Author: GuaPi
 * @Date: 2021-07-29 10:40:49
 * @LastEditors: GuaPi
 * @LastEditTime: 2021-08-09 17:40:08
 */

namespace App\Listeners;


use App\Models\DataCD;
use Illuminate\Support\Facades\Redis;
use StingBo\Mengine\Core\Order;
use StingBo\Mengine\Events\MatchEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use App\Models\InsideTradeBuy;
use App\Models\InsideTradeSell;
use App\Models\InsideTradeOrder;
use App\Models\User;
use App\Models\UserWallet;
use App\Models\DataTkb;
use StingBo\Mengine\Services\MengineService;

class SuccessListener implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    /**
     * Create a new job instance.
     * @param array $transaction
     * @return void
     */
    public function __construct()
    {

    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(MatchEvent $event)
    {
        echo 'chengjiao';
        $order = $event->order;
        $match_order = $event->match_order;
        $volume = $event->volume;
        info("chengjiao",[$event]);


        echo 'buy'."\r\n";
//        if ($order->transaction=="buy") {
//            $data["buy"] = $order->oid;
//            $data["sell"] = $match_order->oid;
//        }else{
//            $data["buy"] = $match_order->oid;
//            $data["sell"] = $order->oid;
//        }
//        $data["transaction"] = $order->transaction;
//        $data["volume"] = $volume;
//        $data = json_encode($data);

//        Redis::hset("order",$order->oid."_".$match_order->oid,$data);
        if($order->transaction == 'buy'){
            echo 'buy'."\r\n";
            $buyorder = InsideTradeBuy::where('order_no',$order->oid)->first()->toArray();
            echo $buyorder['id'];

            $sellorder = InsideTradeSell::where('order_no',$match_order->oid)->get()->toArray();
            echo $sellorder[0]['id'];
            $this->handleBuyTrade($buyorder,$sellorder);
        }elseif($order->transaction == 'sell'){
            echo 'sell';
            $buyorder = InsideTradeBuy::where('order_no',$match_order->oid)->get()->toArray();
            echo $buyorder[0]['id'];
            $sellorder = InsideTradeSell::where('order_no',$order->oid)->first()->toArray();
            echo $sellorder['id'];
            $this->handleSellTrade($sellorder,$buyorder);
        }

    }

    public function handleBuyTrade($entrust, $sellList){
        $maker_fee_rate = get_setting_value('maker_fee_rate', 'exchange', 0.002); //交易手续费比率
        $taker_fee_rate = get_setting_value('taker_fee_rate', 'exchange', 0.002); //交易手续费比率
        $entrust_amount = $entrust['amount'];
        $entrust_money = $entrust['money'];
        $entrust_traded_amount = $entrust['traded_amount']; //交易量 单位：exchange_coin
        $entrust_traded_money = $entrust['traded_money'];  //交易额 单位：base_coin
        foreach ($sellList as $tradeSell) {
            //获取可交易量、可交易额
            if ($entrust['type'] == 1 || $entrust['type'] == 3) {
                //买单限价委托 可与卖单限价委托和市价委托交易
                $entrust_surplus_amount = $entrust['amount'] - $entrust_traded_amount; //剩余交易量 计量单位
                $exchange_amount = min($entrust_surplus_amount, $tradeSell['surplus_amount']);
                if ($tradeSell['type'] == 1 || $tradeSell['type'] == 3) {
                    $unit_price = min($entrust['entrust_price'], $tradeSell['entrust_price']); //成交价
                } else {
                    $unit_price = $entrust['entrust_price']; //成交价
                }
                //$exchange_money = $exchange_amount * $unit_price;
                $exchange_money = PriceCalculate($exchange_amount, '*', $unit_price, 5);
                $entrust_amount -= $exchange_amount;
                $entrust_money -= $exchange_money;
                $entrust_traded_amount += $exchange_amount;
                $entrust_traded_money += $exchange_money;
            } else {
                //买单市价委托 只可与卖单限价委托交易
                $entrust_surplus_money = $entrust['money'] - $entrust_traded_money; //剩余交易额 计量单位
                $buy_amount = $entrust_surplus_money / $tradeSell['entrust_price']; //剩余交易量
                $exchange_amount = min($buy_amount, $tradeSell['surplus_amount']);
                $unit_price = $tradeSell['entrust_price']; //成交价
                //$exchange_money = $exchange_amount * $unit_price;
                $exchange_money = PriceCalculate($exchange_amount, '*', $unit_price, 5);
                $entrust_amount -= $exchange_amount;
                $entrust_money -= $exchange_money;
                $entrust_traded_amount += $exchange_amount;
                $entrust_traded_money += $exchange_money;
            }

            //更新卖单

            $sell_traded_amount = $tradeSell['traded_amount'] + $exchange_amount;
            $sell_traded_money = $tradeSell['traded_money'] + $exchange_money;
            if ($sell_traded_amount == $tradeSell['amount']) {
                //卖单全部成交
                InsideTradeSell::where('id',$tradeSell['id'])->update([
                    'traded_amount' => $sell_traded_amount,
                    'traded_money' => $sell_traded_money,
                    'status' => InsideTradeSell::status_completed,
                ]);
            } else {
                //卖单部分成交

                InsideTradeSell::where('id',$tradeSell['id'])->update([
                    'traded_amount' => $sell_traded_amount,
                    'traded_money' => $sell_traded_money,
                    'status' => InsideTradeSell::status_trading,
                ]);
            }

            $buy_fee = PriceCalculate($exchange_amount, '*', $taker_fee_rate, 5);
            $sell_fee = PriceCalculate($exchange_money, '*', $maker_fee_rate, 5);
            //增加委托成交匹配记录
            $order = InsideTradeOrder::query()->create([
                'buy_order_no' => $entrust['order_no'],
                'sell_order_no' => $tradeSell['order_no'],
                'buy_id' => $entrust['id'],
                'sell_id' => $tradeSell['id'],
                'buy_user_id' => $entrust['user_id'],
                'sell_user_id' => $tradeSell['user_id'],
                'unit_price' => $unit_price,
                'symbol' => $entrust['symbol'],
                'quote_coin_id' => $entrust['quote_coin_id'],
                'base_coin_id' => $entrust['base_coin_id'],
                'trade_amount' => $exchange_amount,
                'trade_money' => $exchange_money,
                'trade_buy_fee' => $buy_fee,
                'trade_sell_fee' => $sell_fee,
            ]);
//            $order
            $timestamp = strtotime(date('Y-m-d H:i:00',time()));
            $dq['Close'] = $unit_price;
            if($entrust['symbol'] == "EC/USDT"){
                $up = DataTkb::where('Date',$timestamp)->update($dq);
            }else{
                $up = DataCD::where('Date',$timestamp)->update($dq);
            }

            //更新用户钱包
            $buy_user = User::query()->find($entrust['user_id']);
            $sell_user = User::query()->find($tradeSell['user_id']);
            //买家得到base_coin_id 扣除quote_coin_id

            $buy_user->update_wallet_and_log($entrust['quote_coin_id'], 'freeze_balance', -$exchange_money, UserWallet::asset_account, 'entrust_exchange',$order->order_id);
            $buy_user->update_wallet_and_log($entrust['base_coin_id'], 'usable_balance', $exchange_amount - $buy_fee, UserWallet::asset_account, 'entrust_exchange',$order->order_id);
//
//            //卖家得到quote_coin_id 扣除base_coin_id
            $sell_user->update_wallet_and_log($entrust['quote_coin_id'], 'usable_balance', $exchange_money - $sell_fee, UserWallet::asset_account, 'entrust_exchange',$order->order_id);
            $sell_user->update_wallet_and_log($entrust['base_coin_id'], 'freeze_balance', -$exchange_amount, UserWallet::asset_account, 'entrust_exchange',$order->order_id);

            //买单委托交易完成 退出循环 更新买单

            if ($entrust['type'] == 1 || $entrust['type'] == 3) {

                if ($entrust_amount == 0) {
                    $entrust_update_data = [
                        'traded_amount' => $entrust_traded_amount,
                        'traded_money' => $entrust_traded_money,
                        'status' => InsideTradeBuy::status_completed,
                    ];

                    if (($entrust_surplus_money = $entrust['money'] - $entrust_traded_money) > 0) {
                        //买家多余冻结余额返还
                        $buy_user->update_wallet_and_log($entrust['quote_coin_id'], 'usable_balance', $entrust_surplus_money, UserWallet::asset_account, 'entrust_exchange');
                        $buy_user->update_wallet_and_log($entrust['quote_coin_id'], 'freeze_balance', -$entrust_surplus_money, UserWallet::asset_account, 'entrust_exchange');
                    }

                    InsideTradeBuy::where('id',$entrust['id'])->update($entrust_update_data);

                    break;
                } else {
                    InsideTradeBuy::where('id',$entrust['id'])->update([
                        'traded_amount' => $entrust_traded_amount,
                        'traded_money' => $entrust_traded_money,
                        'status' => InsideTradeBuy::status_trading,
                    ]);
                }
            } else {
                if ($entrust_money == 0) {
                    InsideTradeBuy::where('id',$entrust['id'])->update([
                        'traded_amount' => $entrust_traded_amount,
                        'traded_money' => $entrust_traded_money,
                        'status' => InsideTradeBuy::status_completed,
                    ]);
                    break;
                } else {
                    InsideTradeBuy::where('id',$entrust['id'])->update([
                        'traded_amount' => $entrust_traded_amount,
                        'traded_money' => $entrust_traded_money,
                        'status' => InsideTradeBuy::status_trading,
                    ]);
                }
            }


        }
    }
    public function handleBuyTrade1($entrust, $sellList){
        $maker_fee_rate = get_setting_value('maker_fee_rate', 'exchange', 0.002); //交易手续费比率
        $taker_fee_rate = get_setting_value('taker_fee_rate', 'exchange', 0.002); //交易手续费比率
        $entrust_amount = $entrust['amount'];
        $entrust_money = $entrust['money'];
        $entrust_traded_amount = $entrust['traded_amount']; //交易量 单位：exchange_coin
        $entrust_traded_money = $entrust['traded_money'];  //交易额 单位：base_coin
        info("entrust",$entrust);
        foreach ($sellList as $tradeSell) {
            //获取可交易量、可交易额
            if ($entrust['type'] == 1 || $entrust['type'] == 3) {
                //买单限价委托 可与卖单限价委托和市价委托交易
                $entrust_surplus_amount = $entrust['amount'] - $entrust_traded_amount; //剩余交易量 计量单位
                $exchange_amount = min($entrust_surplus_amount, $tradeSell['surplus_amount']);
                if ($tradeSell['type'] == 1 || $tradeSell['type'] == 3) {
                    $unit_price = min($entrust['entrust_price'], $tradeSell['entrust_price']); //成交价
                } else {
                    $unit_price = $entrust['entrust_price']; //成交价
                }
                //$exchange_money = $exchange_amount * $unit_price;
                $exchange_money = PriceCalculate($exchange_amount, '*', $unit_price, 5);
                $entrust_amount -= $exchange_amount;
                $entrust_money -= $exchange_money;
                $entrust_traded_amount += $exchange_amount;
                $entrust_traded_money += $exchange_money;
            } else {
                //买单市价委托 只可与卖单限价委托交易
                $entrust_surplus_money = $entrust['money'] - $entrust_traded_money; //剩余交易额 计量单位
                $buy_amount = $entrust_surplus_money / $tradeSell['entrust_price']; //剩余交易量
                $exchange_amount = min($buy_amount, $tradeSell['surplus_amount']);
                $unit_price = $tradeSell['entrust_price']; //成交价
                //$exchange_money = $exchange_amount * $unit_price;
                $exchange_money = PriceCalculate($exchange_amount, '*', $unit_price, 5);
                $entrust_amount -= $exchange_amount;
                $entrust_money -= $exchange_money;
                $entrust_traded_amount += $exchange_amount;
                $entrust_traded_money += $exchange_money;
            }

            //更新卖单

            $sell_traded_amount = $tradeSell['traded_amount'] + $exchange_amount;
            $sell_traded_money = $tradeSell['traded_money'] + $exchange_money;
            if ($sell_traded_amount == $tradeSell['amount']) {
                //卖单全部成交

                InsideTradeSell::where('id',$tradeSell['id'])->update([
                    'traded_amount' => $sell_traded_amount,
                    'traded_money' => $sell_traded_money,
                    'status' => InsideTradeSell::status_completed,
                ]);
            } else {
                //卖单部分成交

                InsideTradeSell::where('id',$tradeSell['id'])->update([
                    'traded_amount' => $sell_traded_amount,
                    'traded_money' => $sell_traded_money,
                    'status' => InsideTradeSell::status_trading,
                ]);
            }

            $buy_fee = PriceCalculate($exchange_amount, '*', $taker_fee_rate, 5);
            $sell_fee = PriceCalculate($exchange_money, '*', $maker_fee_rate, 5);
            //增加委托成交匹配记录
            InsideTradeOrder::query()->create([
                'buy_order_no' => $entrust['order_no'],
                'sell_order_no' => $tradeSell['order_no'],
                'buy_id' => $entrust['id'],
                'sell_id' => $tradeSell['id'],
                'buy_user_id' => $entrust['user_id'],
                'sell_user_id' => $tradeSell['user_id'],
                'unit_price' => $unit_price,
                'symbol' => $entrust['symbol'],
                'quote_coin_id' => $entrust['quote_coin_id'],
                'base_coin_id' => $entrust['base_coin_id'],
                'trade_amount' => $exchange_amount,
                'trade_money' => $exchange_money,
                'trade_buy_fee' => $buy_fee,
                'trade_sell_fee' => $sell_fee,
            ]);
            $timestamp = strtotime(date('Y-m-d H:i:00',time()));
            $dq['Close'] = $unit_price;
            if($entrust['symbol'] == "EC/USDT"){
                $up = DataTkb::where('Date',$timestamp)->update($dq);
            }else{
                $up = DataCD::where('Date',$timestamp)->update($dq);
            }

            //更新用户钱包
            $buy_user = User::query()->find($entrust['user_id']);
            $sell_user = User::query()->find($tradeSell['user_id']);
            //买家得到base_coin_id 扣除quote_coin_id

            $buy_user->update_wallet_and_log($entrust['quote_coin_id'], 'freeze_balance', -$exchange_money, UserWallet::asset_account, 'entrust_exchange');
            $buy_user->update_wallet_and_log($entrust['base_coin_id'], 'usable_balance', $exchange_amount - $buy_fee, UserWallet::asset_account, 'entrust_exchange');
//
//            //卖家得到quote_coin_id 扣除base_coin_id
            $sell_user->update_wallet_and_log($entrust['quote_coin_id'], 'usable_balance', $exchange_money - $sell_fee, UserWallet::asset_account, 'entrust_exchange');
            $sell_user->update_wallet_and_log($entrust['base_coin_id'], 'freeze_balance', -$exchange_amount, UserWallet::asset_account, 'entrust_exchange');

            //买单委托交易完成 退出循环 更新买单

            if ($entrust['type'] == 1 || $entrust['type'] == 3) {

                if ($entrust_amount == 0) {
                    $entrust_update_data = [
                        'traded_amount' => $entrust_traded_amount,
                        'traded_money' => $entrust_traded_money,
                        'status' => InsideTradeBuy::status_completed,
                    ];

                    if (($entrust_surplus_money = $entrust['money'] - $entrust_traded_money) > 0) {
                        //买家多余冻结余额返还
                        $buy_user->update_wallet_and_log($entrust['quote_coin_id'], 'usable_balance', $entrust_surplus_money, UserWallet::asset_account, 'entrust_exchange');
                        $buy_user->update_wallet_and_log($entrust['quote_coin_id'], 'freeze_balance', -$entrust_surplus_money, UserWallet::asset_account, 'entrust_exchange');
                    }

                    InsideTradeBuy::where('id',$entrust['id'])->update($entrust_update_data);

                    break;
                } else {
                    InsideTradeBuy::where('id',$entrust['id'])->update([
                        'traded_amount' => $entrust_traded_amount,
                        'traded_money' => $entrust_traded_money,
                        'status' => InsideTradeBuy::status_trading,
                    ]);
                }
            } else {
                info("entrust_money",[$entrust_money]);
                if ($entrust_money == 0) {
                    InsideTradeBuy::where('id',$entrust['id'])->update([
                        'traded_amount' => $entrust_traded_amount,
                        'traded_money' => $entrust_traded_money,
                        'status' => InsideTradeBuy::status_completed,
                    ]);
                    break;
                } else {
                    InsideTradeBuy::where('id',$entrust['id'])->update([
                        'traded_amount' => $entrust_traded_amount,
                        'traded_money' => $entrust_traded_money,
                        'status' => InsideTradeBuy::status_trading,
                    ]);
                }
            }


        }
    }
    public function handleSellTrade($entrust, $buyList){


        $maker_fee_rate = get_setting_value('maker_fee_rate', 'exchange', 0.002); //交易手续费比率
        $taker_fee_rate = get_setting_value('taker_fee_rate', 'exchange', 0.002); //交易手续费比率
        $entrust_amount = $entrust['amount'];
        $entrust_traded_amount = $entrust['traded_amount']; //交易量 单位：exchange_coin
        $entrust_traded_money = $entrust['traded_money'];  //交易额 单位：base_coin
        foreach ($buyList as $tradeBuy) {
            //卖单限价委托 可与买单限价委托和市价委托交易 （卖单委托计量单位都是交易量amount）
            //卖单市价委托 只可与买单限价委托交易
            $entrust_surplus_amount = $entrust['amount'] - $entrust_traded_amount; //剩余交易量 计量单位
            if ($tradeBuy['type'] == 1 || $tradeBuy['type'] == 3) {
                if ($entrust['type'] == 1 || $entrust['type'] == 3) {
                    //                        $unit_price = max($entrust['entrust_price'],$tradeBuy['entrust_price']);
                    $unit_price = max($entrust['entrust_price'], $tradeBuy['entrust_price']);
                } else {
                    $unit_price = $tradeBuy['entrust_price'];
                }
                $exchange_amount = min($entrust_surplus_amount, $tradeBuy['surplus_amount']);
            } else {
                $unit_price = $entrust['entrust_price'];
                $buy_surplus_amount = $tradeBuy['money'] / $unit_price; //计算买单可交易量
                $exchange_amount = min($entrust_surplus_amount, $buy_surplus_amount);
            }
            //$exchange_money = $exchange_amount * $unit_price;
            $exchange_money = PriceCalculate($exchange_amount, '*', $unit_price, 5);
            $entrust_amount -= $exchange_amount;
            $entrust_traded_amount += $exchange_amount;
            $entrust_traded_money += $exchange_money;

            $buy_traded_amount = $tradeBuy['traded_amount'] + $exchange_amount;
            $buy_traded_money = $tradeBuy['traded_money'] + $exchange_money;

            if (($tradeBuy['type'] == 1 && $buy_traded_amount == $tradeBuy['amount']) || ($tradeBuy['type'] == 2 && $buy_traded_money == $tradeBuy['money'])) {
                //买单全部成交
                InsideTradeBuy::where('id',$tradeBuy['id'])->update([
                    'traded_amount' => $buy_traded_amount,
                    'traded_money' => $buy_traded_money,
                    'status' => InsideTradeBuy::status_completed,
                ]);
            } else {
                //买单部分成交
                InsideTradeBuy::where('id',$tradeBuy['id'])->update([
                    'traded_amount' => $buy_traded_amount,
                    'traded_money' => $buy_traded_money,
                    'status' => InsideTradeBuy::status_trading,
                ]);
            }

            $buy_fee = PriceCalculate($exchange_amount, '*', $maker_fee_rate, 8);
            $sell_fee = PriceCalculate($exchange_money, '*', $taker_fee_rate, 8);

            //增加委托成交匹配记录
            InsideTradeOrder::query()->create([
                'buy_order_no' => $tradeBuy['order_no'],
                'sell_order_no' => $entrust['order_no'],
                'buy_id' => $tradeBuy['id'],
                'sell_id' => $entrust['id'],
                'buy_user_id' => $tradeBuy['user_id'],
                'sell_user_id' => $entrust['user_id'],
                'unit_price' => $unit_price,
                'symbol' => $entrust['symbol'],
                'quote_coin_id' => $entrust['quote_coin_id'],
                'base_coin_id' => $entrust['base_coin_id'],
                'trade_amount' => $exchange_amount,
                'trade_money' => $exchange_money,
                'trade_buy_fee' => $buy_fee,
                'trade_sell_fee' => $sell_fee,
            ]);
            $timestamp = strtotime(date('Y-m-d H:i:00',time()));
            $dq['Close'] = $unit_price;
            if($entrust['symbol'] == "EC/USDT"){
                $up = DataTkb::where('Date',$timestamp)->update($dq);
            }else{
                $up = DataCD::where('Date',$timestamp)->update($dq);
            }
//            $up = DataTkb::where('Date',$timestamp)->update($dq);
            //更新用户钱包
            $buy_user = User::query()->find($tradeBuy['user_id']);
            $sell_user = User::query()->find($entrust['user_id']);
            //买家得到base_coin_id 扣除quote_coin_id


            $buy_user->update_wallet_and_log($entrust['quote_coin_id'], 'freeze_balance', -$exchange_money, UserWallet::asset_account, 'entrust_exchange');
            $buy_user->update_wallet_and_log($entrust['base_coin_id'], 'usable_balance', $exchange_amount - $buy_fee, UserWallet::asset_account, 'entrust_exchange');
            //卖家得到quote_coin_id 扣除base_coin_id
            $sell_user->update_wallet_and_log($entrust['quote_coin_id'], 'usable_balance', $exchange_money - $sell_fee, UserWallet::asset_account, 'entrust_exchange');
            $sell_user->update_wallet_and_log($entrust['base_coin_id'], 'freeze_balance', -$exchange_amount, UserWallet::asset_account, 'entrust_exchange');

            //卖单委托交易完成 退出循环
            if ($entrust_amount == 0) {
                InsideTradeSell::where('id',$entrust['id'])->update([
                    'traded_amount' => $entrust_traded_amount,
                    'traded_money' => $entrust_traded_money,
                    'status' => InsideTradeSell::status_completed,
                ]);
                break;
            } else {
                InsideTradeSell::where('id',$entrust['id'])->update([
                    'traded_amount' => $entrust_traded_amount,
                    'traded_money' => $entrust_traded_money,
                    'status' => InsideTradeSell::status_trading,
                ]);
            }
        }


    }


}
