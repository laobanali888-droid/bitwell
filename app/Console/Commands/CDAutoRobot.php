<?php

namespace App\Console\Commands;

use App\Models\InsideTradeBuy;
use App\Models\InsideTradeDealRobot;
use App\Models\InsideTradeOrder;
use App\Models\InsideTradeSell;
use App\Models\User;
use App\Models\UserWallet;
use App\Models\DataCD;
use App\Services\InsideTradeService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CDAutoRobot extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'CDAutoRobot';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'K线机器人生成CD K线';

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
    public function handle(){
        $weoo['status'] = 3;
        $sell = InsideTradeSell::where('symbol','CD/USDT')->where('status',2)->get()->toArray();
        foreach ($sell as $iu){
            if($iu['amount'] == $iu['traded_amount']){
                $up = InsideTradeSell::where('id',$iu['id'])->update($weoo);
            }
        }
        $buy = InsideTradeBuy::where('symbol','CD/USDT')->where('status',2)->get()->toArray();
        foreach ($buy as $iuo){
            if($iuo['amount'] == $iuo['traded_amount']){
                $upo = InsideTradeBuy::where('id',$iuo['id'])->update($weoo);
            }
        }
        // $lasttkb = DataCD::orderByDesc('id')->first();
        $lastq = DataCD::query()->where('is_1min', 1)->orderByDesc('Date')->first();
        if (blank($lastq)) {
             $last = InsideTradeOrder::where('symbol','CD/USDT')->orderByDesc('order_id')->first();
             $price = $last->unit_price;
             $okprice = $price;
        }else{
            $price = $lastq->Close;
            $last = InsideTradeOrder::where('symbol','CD/USDT')->orderByDesc('order_id')->first();
            $okprice = isset($last->unit_price)?$last->unit_price:0;
        }


        $decimal = 100000;
        $min_rate = get_setting_value('min_rate', 'exchange', 0.04);
        $max_rate = get_setting_value('max_rate', 'exchange', 0.08);
        if ($min_rate < 0) $min_rate = 0;
        if ($max_rate >= 1) $max_rate = 0.99;
        $up_or_down = get_setting_value('up_or_down', 'exchange', 1);
        $rate = mt_rand($min_rate * $decimal, $max_rate * $decimal) / $decimal;
        $change_rate = $up_or_down == 1 ? 1 + $rate : 1 - $rate;
        $base_price = $price;
        $target_price = PriceCalculate($price, '*', $change_rate, 5);
        $now = time();
        $start_date = date('Y-m-d H:i:00',$now);
        $end_date = date('Y-m-d H:i:00',$now + 60);
        $startfen = date('i',$now);
        $weishu = substr($startfen, -1);

        if($weishu % 5 == 0){
            $this->fake_kline('5min',$change_rate, $base_price, $okprice, $start_date, $end_date);
        }
        if(intval($startfen) % 15 == 0){
            $this->fake_kline('15min',$change_rate, $base_price, $okprice, $start_date, $end_date);
        }
        if(intval($startfen) % 30 == 0){
            $this->fake_kline('30min',$change_rate, $base_price, $okprice, $start_date, $end_date);
        }
        $weishuxiaoshu = date('Hi',$now);
        if(intval($weishuxiaoshu) % 100 == 0){
            $this->fake_kline('60min',$change_rate, $base_price, $okprice, $start_date, $end_date);
        }
        if(intval($weishuxiaoshu) % 400 == 0){
            $this->fake_kline('4hour',$change_rate, $base_price, $okprice, $start_date, $end_date);
        }
        $weishuday = date('dH',$now);
        if(intval($weishuday) % 100 == 0){
            $datetime = date('Hi00',time());
            if($datetime == '000000'){
                $this->fake_kline('1day',$change_rate, $base_price, $okprice, $start_date, $end_date);
            }
        }
        if(intval($weishuday) % 700 == 0){
            $datetime = date('Hi00',time());
            if($datetime == '000000'){
                $this->fake_kline('1week',$change_rate, $base_price, $okprice, $start_date, $end_date);
            }
        }
        $weishuyue = date('md',$now);
        if(intval($weishuyue) % 100 == 0){
            $datetime = date('Hi00',time());
            if($datetime == '000000'){
                $this->fake_kline('1mon',$change_rate, $base_price, $okprice, $start_date, $end_date);
            }
        }

        $this->fake_1min_kline($change_rate, $base_price, $okprice, $start_date, $end_date);
    }

    private function fake_1min_kline($change_rate, $base_price, $target_price, $start_date, $end_date){
        $rand = rand(100,1500) / 100000;
        $randclosestr = rand(1000, 2000) / 1000000;
        $cha = $base_price - $target_price;
        if($cha > 0){
            $close = $target_price * (1 - $randclosestr);
        }else{
            $close = $target_price * (1 + $randclosestr);
        }
        $start = strtotime($start_date);
        $current = $start;
        $open = $base_price;
        //$close = $base_price * (1 + $rand);
        $high = $base_price * (1 + $rand);
        $low = $base_price * (1 - $rand);
        $volume = rand(100,5000) / 100;
        $amount = $volume * $open;

        DataCD::query()->create([
            'Date' => $current,
            'Symbol' => 'CD',
            'datetime' => date('Y-m-d H:i:s', $current),
            'Open' => $open,
            'Close' => $close,
            'High' => $high,
            'Low' => $low,
            'LastClose' => $close,
            'Volume' => $volume,
            'Amount' => $amount,
            'is_1min' => 1,
        ]);



        return true;
    }

    private function fake_kline($period,$change_rate, $base_price, $target_price, $start_date, $end_date){

        $periods = [
            '1min' => [60, 'is_1min'],
            '5min' => [300, 'is_5min'],
            '15min' => [900, 'is_15min'],
            '30min' => [1800, 'is_30min'],
            '60min' => [3600, 'is_1h'],
            '4hour' => [14400, 'is_4h'],
            '1day' => [86400, 'is_day'],
            '1week' => [604800, 'is_week'],
            '1mon' => [2592000, 'is_month'],
        ];
        $seconds = $periods[$period][0];
        $flag = $periods[$period][1];
        $rand = rand(100,1500) / 100000;
        $randclosestr = rand(1000, 2000) / 1000000;
        $cha = $base_price - $target_price;
        if($cha > 0){
            $close = $target_price * (1 - $randclosestr);
        }else{
            $close = $target_price * (1 + $randclosestr);
        }
        $start = strtotime($start_date);
        $where_start = $start - $seconds;
        $where_end = $start;
        $open = DataCD::query()->where('Symbol','CD')->where('is_1min', 1)->where('Date', '>=', $where_start)->orderBy('Date', 'asc')->first()['Open'] ?? 0;
        $high = DataCD::query()->where('Symbol','CD')->where('is_1min', 1)->whereBetween('Date', [$where_start, $where_end])->max('High');
        $low = DataCD::query()->where('Symbol','CD')->where('is_1min', 1)->whereBetween('Date', [$where_start, $where_end])->min('Low');

        $current = $start;

        //$close = $base_price * (1 + $rand);
        $allv = DataCD::query()->where('Symbol','CD')->where('is_1min', 1)->whereBetween('Date', [$where_start, $where_end])->sum('Volume') + 0;

        $volume = rand(100,5000) / 100 + $allv;
        $amount = $volume * $open;

        DataCD::query()->create([
            'Date' => $start,
            'Symbol' => 'CD',
            'datetime' => date('Y-m-d H:i:s', $start),
            'Open' => $open,
            'Close' => $close,
            'High' => $high,
            'Low' => $low,
            'LastClose' => $close,
            'Volume' => $volume,
            'Amount' => $amount,
            $flag => 1,
        ]);

        return true;
    }

}
