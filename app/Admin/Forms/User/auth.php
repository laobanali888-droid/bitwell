<?php

namespace App\Admin\Forms\User;

use App\Exceptions\ApiException;
use App\Models\Admin\AdminLog;
use App\Models\Coins;
use App\Models\Country;
use App\Models\User;
use App\Models\UserAuth;
use App\Models\UserWallet;
use Carbon\Carbon;
use Dcat\Admin\Widgets\Form;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class auth extends Form
{
    // 增加一个自定义属性保存ID
    protected $user_id;

    // 构造方法的参数必须设置默认值
    public function __construct($user_id = null)
    {
        $this->user_id = $user_id;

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

        $user_id = $input['user_id'] ?? null;
        if (!$user_id) {
            return $this->error('参数错误');
        }
        $user = User::query()->find($user_id);

        $find = UserAuth::query()->where('id_card', $input['id_card'])->first();

        $Countryinfo = Country::query()->where('id',$input['country_id'])->first();

        $params['country_id'] = $input['country_id'];
        $params['country_code'] = $Countryinfo->code;
        $params['realname'] = $input['realname'];

        $params['id_card'] = $input['id_card'];
        $params['front_img'] = getFullPath($input['front_img']);
        $params['back_img'] = getFullPath($input['back_img']);

        $params['birthday'] = '';
        $params['address'] = '';
        $params['city'] = '';
        $params['postal_code'] = '';
        $params['extra'] = '';
        $params['phone'] = '';
        $params['type'] = 1;
        $params['status'] = UserAuth::STATUS_AUTH;

        $params['remark'] = '';
        $params['check_time'] = Carbon::now()->toDateTimeString();




        if (!blank($find) && $user['user_id'] != $find['user_id']) throw new ApiException('该证件已被认证');

        DB::beginTransaction();
        try {

            $params['user_id'] = $user['user_id'];
            $params['primary_status'] = 1;
            $find = UserAuth::query()->where('user_id', $user['user_id'])->first();

            if (!blank($find)) {
                $find->update($params);
            } else {
                $auth = UserAuth::query()->create($params);
            }

            $user->update(['user_auth_level' => User::user_auth_level_top]);

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }



        return $this->success('认证成功');

    }

    /**
     * Build a form here.
     */
    public function form()
    {

//        Country::getForeverCachedCountry()

//        print_r(\App\Models\Recharge::getRechargeCoins());
//        print_r(Country::getForeverCachedCountry());
//        exit();

//
//        $result = array_column($countries, 'name', 'id');
//


        $result = Country::query()->orderBy('order', 'desc')->pluck('en_name as name', 'id');

        $this->select('country_id', '请选择国籍')->options($result)->default(0);

        $this->text('realname', '真实姓名')->help('真实姓名');
        $this->text('id_card', '证件号码')->help('证件号码');

        $this->image('front_img', '正面照')
            ->uniqueName()
            ->autoUpload()
            ->help('支持 jpg/png/jpeg/gif，大小不超过服务器限制。');

        $this->image('back_img', '背面照')
            ->uniqueName()
            ->autoUpload()
            ->help('支持 jpg/png/jpeg/gif，大小不超过服务器限制。');


        // 设置隐藏表单，传递用户id
        $this->hidden('user_id')->value($this->user_id);


    }

    /**
     * The data of the form.
     *
     * @return array
     */
    public function default()
    {
        return [];
    }
}
