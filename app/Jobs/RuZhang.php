<?php
/*
 * @Descripttion:
 * @version:
 * @Author: GuaPi
 * @Date: 2021-07-29 10:40:49
 * @LastEditors: GuaPi
 * @LastEditTime: 2021-08-09 17:40:08
 */

namespace App\Jobs;


use App\Models\Recharge;
use App\Models\User;
use App\Models\UserWallet;
use App\Models\WalletInfo;
use App\Models\Withdraw;
use App\Models\WalletCollection;
use App\Http\Traits\Job;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use App\Models\Admin\AdminSetting;

class RuZhang implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, Job;

    private $data;

    /**
     * Create a new job instance.
     * @param array $transaction
     * @return void
     */
    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $data = $this->data;
        $type = $data['type'];

        //DB::beginTransaction();
        try {
            if($type == 1){

                $uid = $data['uid'];
                $rechargeid = $data['rechargeid'];
                $re = Recharge::query()->find($rechargeid);
                $walletinfo = WalletInfo::query()->where(['uid' => $uid])->firstOrFail();
                $address = $walletinfo['address'];
                echo "开始".$address."充值 \n\r";
/*                if($re->coin_id == 1091){
                    $url = 'http://www.epicscan.co/api/v2/addresses/'.$address.'/transactions?filter=to';
                    $result = $this->curl_dr($url);
                    $info = $result['items'];
                    if(!empty($info)){
                        foreach ($info as $item){

                            if(strtolower($item['to']['hash']) == strtolower($address)){

                                $same = Recharge::where('txid',$item['hash'])->first();
                                if(!$same){

                                    $amount = $item['value'];
                                    $amount = $amount / 1000000000000000000;
                                    if($amount >= 1){
                                        if ($re->status==0&&$re->amount==$amount){
                                            $rechargeid = $re->id;
                                        }else{
                                            $last = Recharge::where('user_id',$uid)->where('coin_id',1091)->where('status',0)->orderBy('id','DESC')->first();
                                            if(!$last){
                                                $user = User::query()->find($uid);
                                                $resultqs = Recharge::query()->create([
                                                    'user_id' => $uid,
                                                    'username' => $user['username'],
                                                    'coin_id' => 1091,
                                                    'coin_name' => 'EC',
                                                    'datetime' => time(),
                                                    'address' => $address,
                                                    'amount' => $amount,
                                                ]);
                                                $rechargeid = $resultqs->id;
                                            }else{
                                                $rechargeid = $last->id;
                                            }
                                        }

                                        $recharge = Recharge::query()->find($rechargeid);
                                        if($recharge['status'] == 0){
                                            $recharge->update(['status' => 1, 'check_time' => time(), 'remark' => $item['hash'],'txid' => $item['hash'] ,'amount' => $amount]);

                                            $user = User::query()->find($uid);
                                            $wallet = UserWallet::query()->where(['user_id' => $user['user_id'], 'coin_id' => $recharge['coin_id']])->first();
                                            $user->update_wallet_and_log($wallet['coin_id'], 'usable_balance', $amount, UserWallet::asset_account, 'recharge');
                                            echo 'address:'.$address.'++++ECnum:'.$amount;

                                            $mm['uid'] = $uid;
                                            $mm['running_time'] = 1;
                                            $mm['type'] = 5;
                                            $mm['rechargeid'] = $rechargeid;
                                            $this->Ruzhang($mm);
                                        }

                                    }else{
                                        echo '小于1不加address:'.$address.'++++ECnum:'.$amount;
                                    }
                                }
                            }
                        }
                    }
                }else{
//                    $url = 'http://www.epicscan.co/api/v2/addresses/0x9d20236a810D7232eF3E0B071707a319097D4182/token-transfers?type=ERC-20&filter=to&token=0x84933a9fca2eDE0f346E36D0C1480913BB693791';
                    $url = 'http://www.epicscan.co/api/v2/addresses/'.$address.'/token-transfers?type=ERC-20&filter=to&token=0x84933a9fca2eDE0f346E36D0C1480913BB693791';
                    $result = $this->curl_dr($url);

                    $info = $result['items'];
                    //var_dump($url);
                    if(!empty($info)){
                        foreach ($info as $item){

                            if(strtolower($item['to']['hash']) == strtolower($address)){
                                $same = Recharge::where('txid',$item['tx_hash'])->first();
                                if(!$same){
                                    $amount = $item['total']['value'];
                                    $amount = $amount / 1000000000000000000;
                                    echo 'address:'.$address.'++++USDT:'.$amount."\r\n";
                                    if($amount >= 1){
                                        if($re->status==0&&$re->amount==$amount){
                                            $rechargeid = $re->id;
                                        }else{
                                            $last = Recharge::where('user_id',$uid)->where('coin_id',1)->where('status',0)->orderBy('id','DESC')->first();
                                            if(!$last){
                                                $user = User::query()->find($uid);
                                                $resultqs = Recharge::query()->create([
                                                    'user_id' => $uid,
                                                    'username' => $user['username'],
                                                    'coin_id' => 1,
                                                    'coin_name' => 'USDT',
                                                    'datetime' => time(),
                                                    'address' => $address,
                                                    'amount' => 1,
                                                ]);
                                                $rechargeid = $resultqs->id;
                                            }else{
                                                $rechargeid = $last->id;
                                            }
                                        }


                                        $recharge = Recharge::query()->find($rechargeid);
                                        if($recharge['status'] == 0){
                                            $recharge->update(['status' => 1, 'check_time' => time(), 'remark' => $item['tx_hash'],'txid' => $item['tx_hash'] ,'amount' => $amount]);

                                            $user = User::query()->find($uid);
                                            $wallet = UserWallet::query()->where(['user_id' => $user['user_id'], 'coin_id' => $recharge['coin_id']])->first();
                                            $user->update_wallet_and_log($wallet['coin_id'], 'usable_balance', $amount, UserWallet::asset_account, 'recharge');


                                            $mm['uid'] = $uid;
                                            $mm['running_time'] = 1;
                                            $mm['type'] = 2;
                                            $mm['rechargeid'] = $rechargeid;
                                            $this->Ruzhang($mm);
                                            // break;

                                        }
                                    }else{
                                        echo 'address:'.$address.'++++USDTnum:'.$amount;
                                    }
                                }
                            }
                        }
                    }


                    #$url = 'http://www.epicscan.co/api/v2/addresses/0xe52576f3e13F53f7e6637EfB05952a9B1075145a/token-transfers?type=ERC-20&filter=to&token=0x392Cae35De8B7F899Ec3d4b67D37D2d0122aD284';
                    $url = 'http://www.epicscan.co/api/v2/addresses/'.$address.'/token-transfers?type=ERC-20&filter=to&token=0xf76723e751aa6f1e3dd4e12ed3882335906dd73a';
                    $result = $this->curl_dr($url);

                    $info = $result['items'];
                    //var_dump($url);
                    if(!empty($info)){
                        foreach ($info as $item){

                            if(strtolower($item['to']['hash']) == strtolower($address)){
                                $same = Recharge::where('txid',$item['tx_hash'])->first();
                                if(!$same){
                                    $amount = $item['total']['value'];
                                    $amount = $amount / 1000000;
                                    echo 'address:'.$address.'++++CD:'.$amount."\r\n";
                                    if($amount >= 1){
                                        if ($re->status==0&&$re->amount==$amount){
                                            $rechargeid = $re->id;
                                        }else{
                                            $last = Recharge::where('user_id',$uid)->where('coin_id',1093)->where('status',0)->orderBy('id','DESC')->first();
                                            if(!$last){
                                                $user = User::query()->find($uid);
                                                $resultqs = Recharge::query()->create([
                                                    'user_id' => $uid,
                                                    'username' => $user['username'],
                                                    'coin_id' => 1093,
                                                    'coin_name' => 'CD',
                                                    'datetime' => time(),
                                                    'address' => $address,
                                                    'amount' => 1,
                                                ]);
                                                $rechargeid = $resultqs->id;
                                            }else{
                                                $rechargeid = $last->id;
                                            }
                                        }


                                        $recharge = Recharge::query()->find($rechargeid);
                                        if($recharge['status'] == 0){
                                            $recharge->update(['status' => 1, 'check_time' => time(), 'remark' => $item['tx_hash'],'txid' => $item['tx_hash'] ,'amount' => $amount]);

                                            $user = User::query()->find($uid);
                                            $wallet = UserWallet::query()->where(['user_id' => $user['user_id'], 'coin_id' => $recharge['coin_id']])->first();
                                            $user->update_wallet_and_log($wallet['coin_id'], 'usable_balance', $amount, UserWallet::asset_account, 'recharge');

                                            $mm['uid'] = $uid;
                                            $mm['running_time'] = 1;
                                            $mm['type'] = 2;
                                            $mm['rechargeid'] = $rechargeid;
                                            $this->Ruzhang($mm);
                                            // break;

                                        }
                                    }else{
                                        echo 'address:'.$address.'++++USDTnum:'.$amount;
                                    }
                                }
                            }
                        }
                    }
                }*/
            }elseif($type == 2){

                $rechargeid = $data['rechargeid'];
                $uid = $data['uid'];
                $walletinfo = WalletInfo::query()->where(['uid' => $uid])->firstOrFail();
                $recharge = Recharge::query()->find($rechargeid);

                $mq['host'] ='https://geth.monacoxc.io/';
//                $mq['privateKey'] ='0xdb8242b3e49bbdda470c6e0877b0ba5f57a09e87ec4c7ed30fe85b1285ce6a87';
                $mq['privateKey'] ='147a6bfef6ec6a7c3a13b0495ba36e0927fabb8610077d58d9c913ab87846861';
                $mq['toAddress'] =$walletinfo['address'];
                $mq['amount'] =0.001;
                $mq['chainId'] ='41804';
                $url = 'http://127.0.0.1:8080/eth/transfer?host='.$mq['host'].'&privateKey='.$mq['privateKey'].'&toAddress='.$mq['toAddress'].'&amount='.$mq['amount'].'&chainId='.$mq['chainId'];

                $result = $this->curlPost($url,$mq);

                if($result['status'] == 200){
                    $mm['uid'] = $uid;
                    $mm['running_time'] = 30;
                    $mm['type'] = 3;
                    $mm['rechargeid'] = $rechargeid;
                    $this->Ruzhang($mm);

                    $recharge->update(['guijistatus' => 1, 'check_time' => time(), 'feetxid' => $result['data']['hash']]);
                }

            }elseif($type == 3){
                $rechargeid = $data['rechargeid'];
                $uid = $data['uid'];
                $walletinfo = WalletInfo::query()->where(['uid' => $uid])->firstOrFail();
                $recharge = Recharge::query()->find($rechargeid);

                $feehash = $recharge['feetxid'];

                $amount = $recharge['amount'];
                $adminaddress = AdminSetting::where('id',50)->first();
                $to = strtolower($adminaddress->value);
                $key = $walletinfo['privateKey'];
                $hash = $recharge['txid'];

                $url = 'http://www.epicscan.co/api/v2/transactions/'.$feehash;
                $resultq = $this->curl_dr($url);
                if($resultq['result'] == 'success'){
                    $mq['host'] ='https://geth.monacoxc.io/';
                    $mq['privateKey'] =$key;
                    $mq['toAddress'] =$to;
                    $mq['amount'] =$amount;
                    if($recharge["coin_name"]=="USDT"){
                        $mq['contractAddress'] ='0x84933a9fca2eDE0f346E36D0C1480913BB693791';
                    }

                    if($recharge["coin_name"]=="CD"){
                        $mq['contractAddress'] ='0x0413e1fcBDb2F38713a0444589bE4AAdE931f3d0';
                    }

                    $mq['chainId'] ='41804';

                    $url = 'http://127.0.0.1:8080/erc20/transfer?chainId='.$mq['chainId'].'&host='.$mq['host'].'&privateKey='.$key.'&contractAddress='.$mq['contractAddress'].'&toAddress='.$to.'&amount='.$amount;
                    $result = $this->curlPost($url,$mq);
                    if($result['status'] == 200){
                        $recharge->update(['guijistatus' => 2, 'check_time' => time(), 'zhuanchutxid' => $result['data']['hash']]);
                    }
                }else{
                    $mm['uid'] = $uid;
                    $mm['running_time'] = 30;
                    $mm['type'] = 3;
                    $mm['rechargeid'] = $rechargeid;
                    $this->Ruzhang($mm);
                }
            }elseif($type == 4){
                $all = Withdraw::where('status',0)->where('coin_id',1091)->get()->toArray();
                foreach ($all as $item){

                    $address = $item['address'];
                    $amount = $item['amount'];
//                    $key = '0x7c27c3ea8ca7b9f2d0e4e9bfe37665c531b83e80d4e927f3f5e4cb015cabb574';
                    $key = '147a6bfef6ec6a7c3a13b0495ba36e0927fabb8610077d58d9c913ab87846861';
                    $mq['host'] ='https://geth.monacoxc.io/';
                    $mq['privateKey'] =$key;
                    $mq['toAddress'] =$address;
                    $mq['amount'] =$amount;
                    $mq['chainId'] ='41804';
                    $url = 'http://127.0.0.1:8080/eth/transfer?host='.$mq['host'].'&privateKey='.$mq['privateKey'].'&toAddress='.$mq['toAddress'].'&amount='.$mq['amount'].'&chainId='.$mq['chainId'];
                    $result = $this->curlPost($url,$mq);

                    if($result['status'] == 200){
                        $miusi['status'] = 1;
                        $miusi['address_note'] = $result['data']['hash'];
                        $up = Withdraw::where('id',$item['id'])->update($miusi);
                    }
                }
            }elseif($type == 5){
                $rechargeid = $data['rechargeid'];
                $uid = $data['uid'];
                $walletinfo = WalletInfo::query()->where(['uid' => $uid])->firstOrFail();
                $recharge = Recharge::query()->find($rechargeid);
                $adminaddress = AdminSetting::where('id',50)->first();
                $to = strtolower($adminaddress->value);
                $mq['host'] ='https://geth.monacoxc.io/';
                $mq['privateKey'] =$walletinfo['privateKey'];
                $mq['toAddress'] =$to;
                $mq['amount'] =$recharge['amount'] - 0.001;
                $mq['chainId'] ='41804';
                $url = 'http://127.0.0.1:8080/eth/transfer?host='.$mq['host'].'&privateKey='.$mq['privateKey'].'&toAddress='.$mq['toAddress'].'&amount='.$mq['amount'].'&chainId='.$mq['chainId'];

                $result = $this->curlPost($url,$mq);

                if($result['status'] == 200){


                    $recharge->update(['guijistatus' => 2, 'check_time' => time(), 'zhuanchutxid' => $result['data']['hash']]);
                }
            }
            //DB::commit();

            // 区块钱包资金归集
            //            CoinCollection::dispatch(['symbol'=>$transaction['symbol'],'address'=>$transaction['to']])->onQueue('coinCollection');

        } catch (\Exception $e) {
            info($e);
            //DB::rollback();
        }
    }

    public function curlPost( $url, $post_data ){
        $curl = curl_init();
        $jsonStringData = json_encode( $post_data );
        $options = [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_USERAGENT => "Mozilla/5.0 (Windows NT 6.1; rv:12.0) Gecko/20100101 Firefox/12.0",
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Content-Length: ' . strlen( $jsonStringData )
            ],
        ];
        curl_setopt_array( $curl, $options );
        //设置post数据
        curl_setopt( $curl, CURLOPT_POSTFIELDS, $jsonStringData );
        //执行命令
        $data = curl_exec( $curl );
        //关闭URL请求
        if ( $data ) {
            curl_close( $curl );

            $res_data = json_decode( $data, true );

            return $res_data;
        } else {
            $error = curl_errno( $curl );
            curl_close( $curl );
            return ['status' => false, 'data' => '', 'msg' => $error];
        }
    }

    function curl_dr($url){
        $ch = curl_init();
		$url = $url; //查询neo余额
// 		$headers = array(
//             'Ok-Access-Key: 986ab2c3-ee17-4687-8a9e-996f60636a09',
//             );
//         curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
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
