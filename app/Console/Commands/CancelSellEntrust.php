<?php

namespace App\Console\Commands;

use App\Models\InsideTradeSell;
use App\Models\User;
use App\Services\InsideTradeService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use StingBo\Mengine\Services\MengineService;
use StingBo\Mengine\Core\Order;

class CancelSellEntrust extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cancelSellEntrust';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        // 委托超时关闭时间
        $cancel_time = intval(get_setting_value('order_ttl', 'exchange', 120) * 60);

        $orders = InsideTradeSell::query()
            ->whereIn('status', [InsideTradeSell::status_wait, InsideTradeSell::status_trading])
            ->where('created_at', '<', Carbon::now()->subSeconds($cancel_time)->toDateTimeString())
            ->cursor();

        foreach ($orders as $order) {
            $user = User::query()->find($order['user_id']);
            if (!blank($user)) {
                //(new InsideTradeService())->cancelEntrust($user, $order);
                $transactiontype = 'sell';
                $uuid = $user['user_id']; // 用户唯一标识
                $oid = $order['order_no']; // 订单唯一标识
//                $symbol = 'ec2usdt'; // 交易对
                $symbol = $order['symbol'] == 'EC/USDT'?"ec2usdt":"cd2usdt";
                $transaction = $transactiontype; // 交易方向，buy/sell
                $price = $order['entrust_price']; // 交易价格，会根据设置精度转化为整数
                $volume = $order['amount'] - $order['traded_amount']; // 交易数量，会根据设置精度转化为整数


                $orderd = new Order($uuid, $oid, $symbol, $transaction, $volume, $price);
                $ms = new MengineService();
                $ms->deleteOrder($orderd);
            }
        }
    }
}
