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


use StingBo\Mengine\Events\DeleteOrderSuccEvent;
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
use App\Services\InsideTradeService;
use App\Models\UserWallet;

class CheDanListener implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    /**
     * Create a new job instance.
     * @param array $transaction
     * @return void
     */
    public function __construct()
    {
        $this->service = new InsideTradeService();
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(DeleteOrderSuccEvent $event)
    {
        echo 'chedan';
        $order = $event->order;
        $users = User::query()->findOrFail($order->uuid);
        $symbol = $order->symbol=="ec2usdt"?"EC/USDT":"CD/USDT";
        if($order->transaction == 'buy'){
            echo 'buy';
            $entrust = InsideTradeBuy::query()->where(['symbol' => $symbol, 'user_id' => $users['user_id'], 'order_no' => $order->oid])->firstOrFail();
            $res = $this->service->cancelEntrust($users, $entrust);
        }else{
            $entrust = InsideTradeSell::query()->where(['symbol' => $symbol, 'user_id' => $users['user_id'], 'order_no' => $order->oid])->firstOrFail();
            $res = $this->service->cancelEntrust($users, $entrust);
        }

    }


}
