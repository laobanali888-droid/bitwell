<?php
/*
 * @Descripttion:
 * @version:
 * @Author: GuaPi
 * @Date: 2021-07-29 10:40:49
 * @LastEditors: GuaPi
 * @LastEditTime: 2021-08-20 14:30:35
 */

namespace App\Admin\Forms;

use App\Models\Admin\AdminLog;
use App\Models\User;
use Dcat\Admin\Widgets\Form;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class pertain extends Form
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

        $user = User::query()->where('user_id', $user_id)->first();

        if (blank($user)) return $this->error('用户不存在');
        $pid = $input['pid'];




        if ($pid ) {

//            if( is_int($pid) || ctype_digit($pid) ){
//                $agent = User::query()->where(['user_id' => $pid, 'is_agency' => 1])->find($pid);
//            }else {
////
////                $agent = User::query()->where(['account' => $pid, 'is_agency' => 1])->orWhere('username', $pid)->first();
//
//                $agent = User::query()
//                    ->where(function ($query) use ($pid) {
//                        $query->where('account', $pid)
//                            ->orWhere('email', $pid)
//                            ->orWhere('user_id', $pid)
//                            ->orWhere('username', $pid);
//                    })
//                    ->where('is_agency', 1)
//                    ->first();
//
//                $pid = $agent->user_id;
//
//            }


            $agent = User::query()
                ->where(function ($query) use ($pid) {
                    $query->where('account', $pid)
                        ->orWhere('email', $pid)
                        ->orWhere('user_id', $pid)
                        ->orWhere('username', $pid);

                })
                ->where('is_agency', 1)
                ->first();

            $pid = $agent->user_id;


            if (blank($agent)) return $this->error('代理不存在');
            //        if ($agent['deep'] != 4) return $this->error('非基层代理');
            $user_identity_text = User::$userIdentityMap;
            if ($agent->user_identity >= $user->user_identity && $user->user_identity != 1) {
                return $this->error("代理等级设置有误：用户的等级【{$user_identity_text[$user->user_identity]}】高于上级代理【{$user_identity_text[$agent->user_identity]}】，请重新选择");
            }
        }

        DB::beginTransaction();
        try {

            // 更新用户
            $user->update([
                'pid' => $pid,
                'referrer' => $pid,
                'deep' => $user['deep'] + 1,
            ]);

            // 更新用户子集
            //            $this->updateChilds($user->allChildren,$referrer);
            if ($pid) {
                AdminLog::add("设置归属 {$user['username']}", "代理：{$agent['username']} ");
            } else {
                AdminLog::add("设置归属 {$user['username']}", "清除上级代理");
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }

        return $this->success('Processed successfully.');
    }

    public function updateChilds($childs, $referrer)
    {
        if (!blank($childs)) {
            foreach ($childs as $child) {
                $child->update(['pid' => $referrer, 'deep' => $child['deep'] + 5]);
                $this->updateChilds($child->allChildren, $referrer);
            }
        }
    }

    /**
     * Build a form here.
     */
    public function form()
    {
        $this->text('pid', '上级UID')->placeholder('请输入上级用户的 UID 或 账户名')->rules('required');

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
