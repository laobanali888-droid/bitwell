<?php

namespace App\agent\Controllers;


use App\Admin\Renderable\UserTradeStatistics;
use App\Admin\Renderable\UserWalletExpand;
use App\Models\Admin\AdminLog;
use App\Models\Agent;
use App\Models\AgentGrade;
use App\Models\Country;
use App\Models\User;
use App\Models\UserGrade;
use App\Models\UserWallet;
use Dcat\Admin\Admin;
use Dcat\Admin\Form;
use Dcat\Admin\Grid;
use Dcat\Admin\Show;
use Dcat\Admin\Controllers\AdminController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Admin\Actions\User\AddSystemUser;
use App\Admin\Actions\User\AddUser;
use App\Admin\Renderable\Parents;

class UserController extends AdminController
{
    protected $title = '用户列表';

    protected function grid()
    {

        return Grid::make(new User(), function (Grid $grid) {

            Admin::style(<<<CSS
@media screen and (min-width: 2400px) {
  .table-fixed-right {
    display: none ;
  }

}
@media (max-width: 2399px) {
  .table-fixed-right {
    display: block  !important;
  }
}

CSS
            );


            $grid->actions(function (Grid\Displayers\Actions $actions) {

                $actions->disableDelete();
                //$actions->disableQuickEdit();
                $actions->disableEdit();
                $actions->disableView();
                $actions->append(new \App\Admin\Actions\User\ModifyPassword());
                $actions->append(new \App\Admin\Actions\User\RestorePassword());

            });


            // xlsx
            $titles = ['user_id' => 'UID', 'pid' => 'PID', 'phone' => '电话', 'email' => '邮箱', 'invite_code' => '邀请码', 'user_grade' => '级别', 'user_auth_level' => '认证状态', 'status' => '状态', 'created_at' => '时间'];
            $grid->export()->titles($titles)->rows(function (array $rows) use ($titles) {
                foreach ($rows as $index => &$row) {
                    $row['user_grade'] = UserGrade::get_grade_info($row['user_grade'])['grade_name'] ?? $row['user_grade'];
                    $row['user_auth_level'] = User::$userAuthMap[$row['user_auth_level']];
                    $row['status'] = User::$userStatusMap[$row['status']];
                }
                return $rows;
            })->xlsx();

            $grades = AgentGrade::getCachedGradeOption();

            $time = request()->input("时间");
            $ids = collect(User::getChilds(Admin::user()->id))->pluck('user_id');
            $grid->model()
                ->whereIn("users.user_id", $ids)
                ->WithWalletBetRechargeWithdraw($time)
                ->orderByDesc('created_at');

            if (!request()->has('user_identity')) {
                $grid->model()->where('user_identity', 1);
            }

            $grid->column("user_id", "uid");
            $grid->pid;
            $grid->column("username")->limit("25", "...");
            $grid->column("email")->limit("25", "...");
            $grid->column("name");
            $grid->column('user_identity_text', '身份');
            $grid->column('上级')->display('查看上级...')->expand(Parents::make())->help('显示的第1个用户为直推用户，第2个为间推，第3个是间推的间推，以此类推');
            $grid->status->using(['0' => '禁用', '1' => '启用'])->badge([
                0 => 'danger',
                1 => 'success',
            ]);

            $grid->column('is_w', "提现")->using(['0' => '禁用', '1' => '启用'])->badge([
                0 => 'danger',
                1 => 'success',
            ]);
            $grid->column("total_balance", "用户总余额")->help("包含余额，提款未处理资金，以及挖坑金额");
            $grid->column("bet_amount", "下单总额")->help("实际下注金额/只记录下注金额");
            $grid->column("bet_charge", "下单手续费")->help("总计下单扣除手续费");
            $grid->column("bet_profit", "盈亏总额")->display(function ($bet_profit) {
                if ($bet_profit > 0) {
                    $profit_html = "<span style='color: green; font-weight: bold;'>+{$bet_profit}</span>";
                } elseif ($bet_profit < 0) {
                    $profit_html = "<span style='color: red; font-weight: bold;'>{$bet_profit}</span>";
                } else {
                    $profit_html = "<span>{$bet_profit}</span>";
                }
                return $profit_html;
            })->help("盈利-亏损");
            $grid->column("total_recharge_all", "充值总额")->help("包含后台人员手动添加的资金");
            $grid->column("total_recharge_actual", "实际充值总额")->help("客户真是提交的充值订单");
            $grid->column("total_withdraw_all", "提款总额")->help("包含未成功提款");
            $grid->column("total_withdraw_actual", "实际提款总额")->help("成功提款");


            //            $grid->disableViewButton();
            $grid->disableCreateButton();
            //$grid->disableEditButton();
            $grid->disableDeleteButton();
            $grid->disableBatchDelete();

            $grid->fixColumns(0, -1);
            $grid->column('__actions__')->width('200px');
            $grid->filter(function (Grid\Filter $filter) use ($grades) {
                $filter->where('user_id', function ($q) {
                    $q->where('users.user_id', $this->input);
                })->width(3);

                $filter->where('username', function ($q) {
                    $q->where('username', $this->input)->orWhere('phone', $this->input)->orWhere('email', $this->input);
                }, "用户名/手机/邮箱")->width(3);
                $filter->whereBetween('时间', function ($q) {

                })->date()->width(4);
                $filter->equal('pid', '代理商UID')->placeholder('输入邀请人UID/代理商UID')->width(3);
                $filter->where('agent_id', function ($query) {
                    $referrer = $this->input;
                    $childs = collect(get_childs($referrer))->pluck('user_id')->toArray();
                    $query->whereIn('users.user_id', $childs);
                }, '链上查询')->placeholder('代理商UID')->width(3);
                $filter->equal('user_identity', "会员等级")->select([
                    1 => "普通用户", 2 => "一级代理", 3 => '二级代理', 4 => "三级代理"
                ])->default(1)->width(4);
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
            $form->switch('status');
            $form->switch('trade_status');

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
