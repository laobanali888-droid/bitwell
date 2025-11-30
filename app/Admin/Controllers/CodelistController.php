<?php

namespace App\Admin\Controllers;

use App\Admin\Actions\User\AddSystemUser;
use App\Admin\Actions\User\AddUser;
use App\Admin\Actions\User\UserCode;
use App\Admin\Renderable\Parents;
use App\Models\Admin\AdminLog;
use App\Models\Agent;
use App\Models\AgentGrade;
use App\Models\VerificationCodeList;



use App\Models\User;
use App\Models\UserGrade;
use Dcat\Admin\Admin;
use Dcat\Admin\Controllers\AdminController;
use Dcat\Admin\Form;
use Dcat\Admin\Grid;
use Dcat\Admin\Show;
use Illuminate\Http\Request;
use function Denpa\Bitcoin\to_fixed;

class CodelistController extends AdminController
{
    protected $title = '验证码列表';

    protected function grid()
    {
        return Grid::make(new VerificationCodeList(), function (Grid $grid) {

            // 默认按发送时间倒序
            $grid->model()->orderByDesc('id');

            // 列展示
            $grid->column('id', 'ID')->sortable();
            $grid->column('account', '账号');

            // type：0手机，1邮箱
            $grid->column('type', '类型')->using([
                0 => '手机',
                1 => '邮箱',
            ])->badge([
                0 => 'primary',
                1 => 'success',
            ]);

            // ftype：验证码用途
            $grid->column('ftype', '用途')->using([
                0 => '注册验证码',
            ])->badge([
                0 => 'warning',
            ]);

            // 发送时间
            $grid->column('created_at', '发送时间')->sortable();

            // 禁用按钮
            $grid->disableCreateButton();
            $grid->disableDeleteButton();
            $grid->disableEditButton();
            $grid->disableViewButton();
            $grid->disableBatchDelete();

            // 过滤器
            $grid->filter(function (Grid\Filter $filter) {

                // 手机/邮箱筛选
                $filter->equal('type', '类型')->radio([
                    0 => '手机',
                    1 => '邮箱',
                ])->width(3);

                // 用途筛选
                $filter->equal('ftype', '用途')->select([
                    0 => '注册验证码',
                ])->width(3);

                // 时间区间
                $filter->between('created_at', '发送时间')->datetime()->width(4);
            });
        });
    }



    public function agents(Request $request)
    {
        $q = $request->get('q');
        $options = Agent::query()->where(['pid' => $q, 'is_agency' => 1])->select(['id', 'username as text'])->get()->toArray();
        array_unshift($options, []);
        return $options;
    }

    /**
     * Make a show builder.
     *
     * @param mixed $id
     *
     * @return Show
     */
    protected function detail($id)
    {
        return Show::make($id, new User(), function (Show $show) {
            $show->user_id;
            $show->account;
            $show->account_type;
            $show->username;
            $show->pid;
            $show->deep;
            $show->path;
            $show->country_code;
            $show->phone;
            $show->email;
            $show->avatar;
            $show->password;
            $show->payword;
            $show->invite_code;
            $show->user_grade;
            $show->user_identity;
            $show->user_auth_level;
            $show->login_code;
            $show->status;
            $show->reg_ip;
            $show->last_login_time;
            $show->last_login_ip;
            $show->created_at;
            $show->updated_at;
        });
    }

    /**
     * Make a form builder.
     *
     * @return Form
     */
    protected function form()
    {
        return Form::make(new User(), function (Form $form) {

            $form->text('user_id')->readOnly();
            $form->text('username')->rules("required:users,username");
            $form->text('name');

            $form->number('credit_score', '信用分');
            $form->switch('status');
            $form->switch('trade_status');
            $form->switch('is_w', '是否可提现');
            $form->switch('is_pwd', '修改登录密码');
            $form->switch('is_pay_pwd', '修改支付密码');
            $form->radio('is_open_vip', 'VIP机制')->options([0 => '不显示', 1 => '否', 2 => '是']);
            $form->textarea('remark', "备注");

            $form->radio('is_system', '系统账户')->options([0 => '否', 1 => '是']);




//            $form->text('pid', "上级ID")->rules("required:users,pid");
//            $form->text('referrer', "代理ID");
//            $form->text('invite_code')->disable();

            $form->old = $form->model()->toArray();
            $form->saved(function (Form $form) {
                $form->new = $form->updates();
                $form->logName = "user";

                AdminLog::add($form, "用户" . ($form->username ?: ''));
            });
        });
    }
}
