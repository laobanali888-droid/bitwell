<?php

namespace App\Console\Commands;

use App\Models\DataCD;
use App\Models\InsideTradeBuy;
use App\Models\InsideTradeDealRobot;
use App\Models\InsideTradeOrder;
use App\Models\InsideTradeSell;
use App\Models\User;
use App\Models\UserWallet;
use App\Models\DataTkb;
use App\Models\UserWalletLog;
use App\Services\InsideTradeService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use StingBo\Mengine\Core\Order;
use StingBo\Mengine\Services\MengineService;

class Success extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'Success';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'K线机器人生成EC K线';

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
     * @throws \Exception
     */
    public function handle()
    {

        $entrust = InsideTradeBuy::query()->whereIn('status',array(1,2))->where(['symbol' => "EC/USDT",  'id' => "4525"])->firstOrFail();

        $uuid = $entrust['user_id']; // 用户唯一标识
        $oid = $entrust['order_no']; // 订单唯一标识
        $symbol = 'ec2usdt'; // 交易对
        $transaction = "buy"; // 交易方向，buy/sell
        $price = $entrust['entrust_price']; // 交易价格，会根据设置精度转化为整数
        $volume = $entrust['amount'] - $entrust['traded_amount']; // 交易数量，会根据设置精度转化为整数

        $order = new Order($uuid, $oid, $symbol, $transaction, $volume, $price);

        $ms = new MengineService();


        $data = Redis::hGet($order->node_link, $order->node);
        dd(blank($data));
        $obj = unserialize($data);
        dd($order);
        info($obj);
//        $ms->deleteOrder($obj);



    }



}
