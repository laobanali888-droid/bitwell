<?php

namespace App\Admin\Forms\Recharge;


use App\Models\Admin\AdminLog;
use App\Models\Recharge;
use App\Models\RechargeManual;
use App\Models\User;
use App\Models\UserWallet;
use Dcat\Admin\Admin;
use Dcat\Admin\Traits\LazyWidget;
use Dcat\Admin\Widgets\Form;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;


class Check2 extends Form
{
    // 增加一个自定义属性保存ID
    use LazyWidget;

    protected $coinName;
    protected $coinPrice;

    /**
     * Handle the form request.
     *
     * @param array $input
     *
     * @return Response
     */
    public function handle(array $input)
    {
        // return $this->error('Your error message.');

        //        return $this->success('Processed successfully.', '/');

        $status = $input['status'];


        if (!isset($input['dznum'])) {
            return $this->error('到账金额不能为空');
        }
        $dznum = $input['dznum'];

        $price = $input['price'];


        if (blank($status)) {
            return $this->error('请选择状态');
        }


        DB::beginTransaction();
        try {
            // 更新记录
            $data = RechargeManual::query()->with(['user'])->find($this->payload['id']);
            $c_name = $this->getName($data->name);


            $name = User::getUserName($data->user->user_id);

            $arr = [1 => '通过', 2 => '拒绝'];
            $text = "审核状态:{$arr[$status]}\n充值金额:$data->num";
            $title = "充值订单 id:$data->id 用户:$name";

            if ($data->status === 0) {

                $num2 = null;
                if ($status == 1) {
                    $text .= "\n到账金额:$dznum";
                    $note = null;

                    if ($c_name != 'USDT') {
                        $num2 = PriceCalculate($data->price, '*', $dznum, 6);
                        $note = "[{$c_name} 单价:$price 充值数量：$dznum  换算 $num2 USDT]";
                        $text .= "\n到账金额:$num2 $c_name 单价 $data->price";
                    } else {
                        $text .= "\n到账金额:$dznum";
                    }

                    (new RechargeManual())->agree($data->id, $dznum, $note, $num2);
                } else {
                    (new RechargeManual())->reject($data->id);
                }
            } else {
                $title = "充值复查 $title";

                if ($status == 1) {
                    $num = $dznum - $data->dznum;
                    $data->dznum = $dznum;

                } else {
                    $num = 0 - $data->dznum;
                    $data->dznum = 0;
                }

                $note = "充值复查";

                if ($c_name != 'USDT') {
                    $num2 = PriceCalculate($data->price, '*', $data->dznum, 6);

                    $note = "[{$c_name} 单价:$price 充值数量：$dznum  换算 $num2 USDT]";
                    $amount = Recharge::query()->where('id', $data->orderlist)->value('amount');

                    $num = $num2 - $amount;
                    $text .= "\n到账金额:$data->dznum $c_name -> $dznum $c_name [$amount USDT -> $num2 USDT] 上分:$num USDT";

                    $dznum = $num2;
                } else {
                    $text .= "\n到账金额:$data->dznum -> $dznum 上分:$num";
                }


                $data->status = $status;
                $data->save();

                $data->user->update_wallet_and_log(1, 'usable_balance', $num, UserWallet::asset_account, 'RecheckRecharge', "充值复查");
                Recharge::query()->where('id', $data->orderlist)->update(['status' => $status, "amount" => $dznum, "note" => $note]);
            }

            AdminLog::add($title, $text);
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }

        return $this->success('审核成功');
    }

    /**
     * Build a form here.
     */
    public function form()
    {

        try {
            $data = RechargeManual::query()->with(['user'])->find($this->payload['id']);//        dd($data->image);
            if (blank($data->user)) {
                return;
            }

            $name = User::getUserName($data->user->user_id);
//            dd($data->name);
            if ($data->status === 0) {
                $data->dznum = $data->num;
            }

            $this->display("username", "账号")->value($name);
            $this->display("name", "链")->value($data->name);
            $this->display('account', '充值地址')->value($data->account);
            $this->display('num', '充值金额 ')->value($data->num);
            $this->html("<a href='$data->image' target='_blank'> <img style='width: 200px' src='$data->image'></a>", "图片凭证");
            $this->text('dznum', "到账金额")->rules("required|numeric", [
                'required' => "到账金额不能为空",
                'numeric' => "到账金额请填写数字",
            ])->default($data->dznum);


            $c_name = $this->getName($data->name);
            if ($c_name != 'USDT') {

                $Price2 = PriceCalculate($data->price, '*', $data->num, 6);

                $this->display('price', "单价")->value($data->price);

                $this->text('num2', "换算金额")->disable()->addElementClass(['num2'], false)->value($Price2);
                // 存储币种名称和单价用于前端计算
                $this->coinName = $c_name;
            }
            $this->hidden('price')->value($data->price);
            $this->radio('status')->options(array_only(RechargeManual::$statusMap, [1, 2]))->rules('required|in:1,2', [
                'required' => "请选择状态"
            ])->default($data->status);

            // 添加前端JavaScript代码
            $this->addDynamicCalculationScript();
        } catch (\Exception $e) {
            info($e->getMessage());
        }

    }

    protected function addDynamicCalculationScript()
    {
        if ($this->coinName && $this->coinName != 'USDT') {
            $script = <<<JS
// 监听到账金额输入变化
$(document).on('input', 'input[name="dznum"]', function() {

    var dznum = $(this).val();
    var price = document.querySelector('input[name="price"]').value;
    var num2 = document.querySelector('input[name="num2"]');
    
    if (dznum && !isNaN(dznum) && price) {
        var calculatedAmount = parseFloat(dznum) * parseFloat(price);
        // 更新换算金额显示
        num2.value = calculatedAmount.toFixed(6);
       
    } else {
           num2.value = 0;
    
    }
});

// 初始化时也绑定一次事件
Dcat.ready(function () {
    $('input[name="dznum"]').trigger('input');
});
JS;
            Admin::script($script);
        }
    }


    /**
     * The data of the form.
     *
     * @return array
     */
    public function default()
    {
        return [
            "id" => $this->payload['id'],
            "image" => $this->payload['image'],
        ];
    }


    public function getPrice($coin_name, $num = 10)
    {
        $currency = strtolower($coin_name . "UsdT");
        $price = Cache::store('redis')->get('market:' . "$currency" . '_detail')['close'];
        if ($price > 0 && $num) {
            $price = PriceCalculate($num, '*', $price, 6);
        }
        return $price;
    }

    public function getName($name)
    {
        $c_name = $name;
        $arr = explode('-', $name);
        if (count($arr) > 1) {
            $c_name = $arr[count($arr) - 1];
        }

        return $c_name;
    }

}
