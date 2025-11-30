<?php

namespace App\Console\Commands;

use App\Http\Traits\Job;
use App\Models\Recharge;
use App\Models\User;
use App\Models\UserWallet;
use App\Models\WalletInfo;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class CZCD extends Command
{
    use Job;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'czcd';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'cd充值';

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
        $s = 0;
        $max = 10;
        while (true) {
            $date = date("Y-m-d H:i:s",time());
            // 计算 3 天前的时间
            $threeDaysAgo = Carbon::now()->subDays(3);
            echo "开始执行任务 {$date} --$s\n";
            $user = User::query()->where('last_login_time', '>=', $threeDaysAgo)->orderBy("last_login_time", "desc")->get()->toArray();

            $txid = Recharge::query()->where("coin_name","CD")->pluck("id","txid");

            foreach ($user as $v) {
                try {
                    $uid = $v["user_id"];
                    $walletinfo = WalletInfo::query()->where(['uid' => $uid])->first();
                    if (!blank($walletinfo)) {
                        $address = $walletinfo->address;

//                        $url = 'http://www.epicscan.co/api/v2/addresses/0x8521fbD21308D1aB96045d2ce72dbffAbd32cCD1/token-transfers?type=ERC-20&filter=to&token=0x726c6426027143f27f6BCbdAf35e5C6e29d03B94';
                        $url = 'http://www.epicscan.co/api/v2/addresses/'.$address.'/token-transfers?type=ERC-20&filter=to&token=0x0413e1fcBDb2F38713a0444589bE4AAdE931f3d0';
//                        echo $url."\n";
                        $result = $this->curl_dr($url);



                        if (isset($result['items'])) {
                            $info = $result['items'];
                            if (!empty($info)) {
                                foreach ($info as $item) {

                                    if (strtolower($item['to']['hash']) == strtolower($address)&&!isset($txid[$item['tx_hash']])) {

                                        $same = Recharge::where('txid', $item['tx_hash'])->first();

                                        if (!$same) {

                                            $amount = $item['total']['value'];
                                            $amount = $amount / 1000000;
                                            if ($amount >= 1) {
                                                echo 'address:' . $address . '++++CD num:' . $amount . "\n";

                                                $resultqs = Recharge::query()->create([
                                                    'user_id' => $uid,
                                                    'username' => $v['username'],
                                                    'coin_id' => 1093,
                                                    'coin_name' => 'CD',
                                                    'datetime' => time(),
                                                    'address' => $address,
                                                    'amount' => 1,
                                                ]);
                                                $rechargeid = $resultqs->id;


                                                $recharge = Recharge::query()->find($rechargeid);
                                                if ($recharge['status'] == 0) {
                                                    $recharge->update(['status' => 1, 'check_time' => time(), 'remark' => $item['tx_hash'],'txid' => $item['tx_hash'] ,'amount' => $amount]);

                                                    $user = User::query()->find($uid);
                                                    $wallet = UserWallet::query()->where([
                                                        'user_id' => $user['user_id'],
                                                        'coin_id' => $recharge['coin_id']
                                                    ])->first();

                                                    $user->update_wallet_and_log($wallet['coin_id'], 'usable_balance', $amount, UserWallet::asset_account, 'recharge');


                                                    $mm['uid'] = $uid;
                                                    $mm['running_time'] = 1;
                                                    $mm['type'] = 2;
                                                    $mm['rechargeid'] = $rechargeid;
                                                    $this->Ruzhang($mm);
                                                }

                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                } catch (\Exception $e) {
                    info($e);
                }
            }
            $s++;
            if ($s>=$max){
                echo "跳出 $s\n";
                break;
            }
            sleep(10);

        }

    }

    function curl_dr($url){
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_0);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        $res = curl_exec($ch);
        curl_close($ch);
        //var_dump($res);
        $res_decode = json_decode($res,true);
        return $res_decode;
    }

}
