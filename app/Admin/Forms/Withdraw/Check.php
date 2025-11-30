<?php

namespace App\Admin\Forms\Withdraw;

use App\Events\WithdrawEvent;
use App\Models\Admin\AdminLog;
use App\Models\User;
use App\Models\UserWallet;
use App\Models\Withdraw;
use App\Services\CoinService\GethTokenService;
use App\Services\UdunWalletService;
use Dcat\Admin\Traits\LazyWidget;
use Dcat\Admin\Widgets\Form;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class Check extends Form
{
    use LazyWidget;

    // 增加一个自定义属性保存ID
    protected $id;

    // 构造方法的参数必须设置默认值
    public function __construct($id = null)
    {
        $this->id = $id;

        parent::__construct();
    }

    /**
     * Handle the form request.
     *
     * @param array $input
     *
     * @return Response
     */
    public function handle(array $input)
    {
        // dump($input);

        // return $this->error('Your error message.');

        //        return $this->success('Processed successfully.', '/');

        $id = $input['id'] ?? null;
        $status = $input['status'] ?? 0;
        $remark = $input['remark'] ?? '';
        $address = $input['address'] ?? '';

        if (!$id) {
            return $this->error('参数错误');
        }

        $item = Withdraw::query()->find($id);
        if (!$item) {
            return $this->error('记录不存在');
        }

        // 非待审核状态 不可撤销


        DB::beginTransaction();
        try {
            // 更新记录
            $update_data = ['status' => $status, 'check_time' => time(), 'remark' => $remark, 'address' => $address];

            // TODO 处理后续业务
//            if ($status == 1) {
//
//                if ($item['coin_name'] == 'USDT' || $item['coin_name'] == 'CD') {
//                    //echo 1;die;
//                    $to = $item['address'];
//                    // if (!isETHAddress($to)) return $this->error('提币地址错误，只支持ERC20地址');
//
//                    // $from = '0x518EFf46032e8a43Ae64629C9D2cB5c180D96fD3';
//                    // $from_pk = '375a89dd4f45619b99e7029a5e169a8b0bbdc659644b50dabe31a4861ff91932';
//                    // $contractAddress = config('coin.erc20_aetc.contractAddress');
//                    // $hash = (new GethTokenService($contractAddress, config('coin.erc20_aetc.abi')))->sendRawToken($from, $from_pk, $to, $item['amount'], $contractAddress);
//                    // if (!$hash) return $this->error('交易构建失败');
//                    $amount = $item['amount'];
////                    $key = '0x7c27c3ea8ca7b9f2d0e4e9bfe37665c531b83e80d4e927f3f5e4cb015cabb574';
//
//
//
//                    if ($item['coin_name']== 'USDT'){
//                        $key = '147a6bfef6ec6a7c3a13b0495ba36e0927fabb8610077d58d9c913ab87846861';
//                        $mq['contractAddress'] ='0x84933a9fca2eDE0f346E36D0C1480913BB693791';
//                    }else{
//                        $key = '147a6bfef6ec6a7c3a13b0495ba36e0927fabb8610077d58d9c913ab87846861';
//                        $mq['contractAddress'] ='0x0413e1fcBDb2F38713a0444589bE4AAdE931f3d0';
//                    }
//                    $mq['host'] ='https://geth.monacoxc.io/';//地址
//                    $mq['privateKey'] =$key;//key
//                    $mq['toAddress'] =$to;//
//                    $mq['amount'] =$amount;
//                    $mq['chainId'] ='41804';
//                    $url = 'http://127.0.0.1:8080/eth/transfer?host='.$mq['host'].'&privateKey='.$mq['privateKey'].'&toAddress='.$mq['toAddress'].'&amount='.$mq['amount'].'&chainId='.$mq['chainId'];
//
//                    $url = 'http://127.0.0.1:8080/erc20/transfer?chainId='.$mq['chainId'].'&host='.$mq['host'].'&privateKey='.$key.'&contractAddress='.$mq['contractAddress'].'&toAddress='.$to.'&amount='.$amount;
//                    $result = $this->curlPost($url,$mq);
//                    //var_dump($result);
//                    if($result['status'] == 200){
//                        $update_data['hash'] = $result['data']['hash'];
//                    }else{
//                        return $this->error('未知错误');
//                    }
//
//
//                }else if($item['coin_name']=="EC"){
//                    $key = '147a6bfef6ec6a7c3a13b0495ba36e0927fabb8610077d58d9c913ab87846861';
//                    $mq['host'] ='https://geth.monacoxc.io/';
//                    $mq['privateKey'] =$key;
//                    $mq['toAddress'] =$item['address'];
//                    $mq['amount'] =$item['amount'];
//                    $mq['chainId'] ='41804';
//                    $url = 'http://127.0.0.1:8080/eth/transfer?host='.$mq['host'].'&privateKey='.$mq['privateKey'].'&toAddress='.$mq['toAddress'].'&amount='.$mq['amount'].'&chainId='.$mq['chainId'];
//                    $result = $this->curlPost($url,$mq);
//                    if($result['status'] == 200){
//                        $update_data['hash'] = $result['data']['hash'];
//                    }
//                } else {
//                    //echo 2;die;
//                    // 发送提币申请到优盾钱包
//                    event(new WithdrawEvent($item));
//                }
//            } else {
//                // 审核拒绝 退还用户余额
//                // 更新用户资产
//                $user = User::query()->find($item['user_id']);
//                $user->update_wallet_and_log($item['coin_id'], 'usable_balance', $item['total_amount'], UserWallet::asset_account, 'reject_withdraw');
//            }

            $user = User::query()->find($item['user_id']);
            $name = AdminLog::getUserName($item['user_id']);
            $title = "提币订单 id:$id 用户:$name";
            $statusMap = Withdraw::$statusMap;
            $text = "审核状态:{$statusMap[$status]}\n提币数量:{$item['total_amount']}\n实际到账数量:{$item['amount']} \n提币地址:{$item['address']}";
            if ($address != $item['address']) {
                $text .= "->$address";
            }
            if ($item['status'] != $status) {
                if ($item['status'] != Withdraw::status_wait) {
                    $title = "提币复查 $title";
                    $total_amount = $item['total_amount'];
                    if ($status == Withdraw::status_pass) {
                        $total_amount = -$item['total_amount'];
                    }
                    $user->update_wallet_and_log($item['coin_id'], 'usable_balance', $total_amount, UserWallet::asset_account, 'recheck_withdraw');
                } else {
                    if ($status == Withdraw::status_reject) {
                        $user->update_wallet_and_log($item['coin_id'], 'usable_balance', $item['total_amount'], UserWallet::asset_account, 'reject_withdraw');
                    }
                }
            }


            AdminLog::add($title, $text);
            $item->update($update_data);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }

        return $this->success('审核成功');
    }

    public function curlPost($url, $post_data)
    {
        $curl = curl_init();
        $jsonStringData = json_encode($post_data);
        $options = [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_USERAGENT => "Mozilla/5.0 (Windows NT 6.1; rv:12.0) Gecko/20100101 Firefox/12.0",
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Content-Length: ' . strlen($jsonStringData)
            ],
        ];
        curl_setopt_array($curl, $options);
        //设置post数据
        curl_setopt($curl, CURLOPT_POSTFIELDS, $jsonStringData);
        //执行命令
        $data = curl_exec($curl);
        //关闭URL请求
        if ($data) {
            curl_close($curl);

            $res_data = json_decode($data, true);

            return $res_data;
        } else {
            $error = curl_errno($curl);
            curl_close($curl);
            return ['status' => false, 'data' => '', 'msg' => $error];
        }
    }

    /**
     * Build a form here.
     */
    public function form()
    {

        $this->text('address');
        $this->radio('status')->options(array_only(Withdraw::$statusMap, [0, 1, 2]))->rules('required|in:0,1,2');
        $this->textarea('remark', '备注');

        // 设置隐藏表单，传递用户id
        $this->hidden('id')->value($this->id);
    }

    /**
     * The data of the form.
     *
     * @return array
     */
    public function default()
    {
        return [
            "address" => $this->payload["address"],
            "status" => $this->payload["status"],
            "remark" => $this->payload["remark"],
            "id" => $this->payload["id"],
        ];
    }
}
