<?php

namespace App\Jobs;

use App\Models\SecondOrder;
use App\Models\SustainableAccount;
use App\Models\UserWallet;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

class Second implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private $data;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($data)
    {
        //
        $this->data = $data;

    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        //

        $cd = Cache::store('redis')->get($this->data->symbol_cache_key);

        $order = SecondOrder::query()->with(['user_config', 'second'])->find($this->data->id);
        if (!$order->close_status) {
            return;
        }

        $orderprofit_rate = $order->second->profit_rate;
        $user = $order->user;


        $close_price = $cd["close"];


        if (($order->expected == 1 && $close_price > $order->order_price) || ($order->expected == 0 && $close_price < $order->order_price)) {
            $result_status = 1;
        } else {
            $result_status = 2;

        }

        $rand = mt_rand(1, 100);



        $user_config = $order->user_config;


        if ($order->control_status) {
            $result_status = $order->control_status;

            if (($result_status == 1 && $order->expected == 0) || ($result_status == 2 && $order->expected == 1)) {
                $close_price = $this->getPrice($order->order_price, 0);
                echo "0--- {$close_price} \n";
            } else {
                $close_price = $this->getPrice($order->order_price, 1);
                echo "1--- {$close_price} \n";
            }


        } else {


            if ( intval($user_config["result_status"]) > 0 ) {

                $res = $user_config["num"] - $rand;
                if ($user_config["num"] == 100 || $res >= 1 || intval($user_config["result_status"]) == 1 ) {

                    if ($order->expected == 0) {
                        $close_price = $this->getPrice($order->order_price, 0);
                        echo "0--- {$close_price} \n";
                    } else {
                        $close_price = $this->getPrice($order->order_price, 1);
                        echo "1--- {$close_price} \n";
                    }

                    $result_status = 1;
                }elseif ($user_config["num"] == 0 || $res <= 0 || intval($user_config["result_status"]) == 2 ) {
                    if ($order->expected == 1) {
                        $close_price = $this->getPrice($order->order_price, 0);
                        echo "0--- {$close_price} \n";
                    } else {
                        $close_price = $this->getPrice($order->order_price, 1);
                        echo "1--- {$close_price} \n";
                    }

                    $result_status = 2;
                }else{
                    $result_status = 2;
                }

            }
        }

        $order->result_status = $result_status;
        $order->close_price = $close_price;
        $profit = $orderprofit_rate / 100 * $order->amount;
        $order->profit = $order->result_status == 2 ? -$order->amount : $profit;


        $order->close_status = 0;

        $order->save();
        info("订单 {$order->id} 控制单 {$order->control_status} 反向 $order->expected  点数 $rand 用户配置 {$user_config["result_status"]} 比例 {$user_config["num"]} 结果 {$order->result_status}");
        echo "订单 {$order->id} 控制单 {$order->control_status} 反向 $order->expected  点数 $rand 用户配置 {$user_config["result_status"]} 比例 {$user_config["num"]} 结果 {$order->result_status}\n";
//        $wallet = SustainableAccount::getContractAccount($order->user_id);
        $wallet = UserWallet::query()->where(['user_id' => $user['user_id'], 'coin_id' => 1])->first();
        $log_type = 'res_second'; // 合约开仓冻结
        $user->update_wallet_and_log($wallet['coin_id'], 'freeze_balance', -$order->amount, UserWallet::asset_account, $log_type, '', $order->id);
        $win = $order->amount + $order->profit;
        if ($win > 0) {
            $user->update_wallet_and_log($wallet['coin_id'], 'usable_balance', $win, UserWallet::asset_account, $log_type, '', $order->id);
        }

    }

    public function randomFloat($min = 0, $max = 1)
    {
        $num = $min + mt_rand() / mt_getrandmax() * ($max - $min);
        return sprintf("%.2f", $num);
    }


    public function getPrice($num, $type)
    {
//        $offset = $this->randomFloat(1.0000, 1.5000);
//
//        if ($type) {
//            return $num + $offset;
//        } else {
//            return $num - $offset;
//        }


        $offset = $this->randomFloat(1, 5);

        $offset = $offset/1000;

        if ($type) {
            return $num + ($num*$offset);
        } else {
            return $num - ($num*$offset);
        }

    }
}
