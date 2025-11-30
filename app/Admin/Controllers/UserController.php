<?php

namespace App\Admin\Controllers;


use App\Admin\Actions\User\UserCode;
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
use function Denpa\Bitcoin\to_fixed;
use function foo\func;

class UserController extends AdminController
{
    protected $title = '用户列表';

    protected function grid()
    {

        return Grid::make(new User(), function (Grid $grid) {

            Admin::style(<<<CSS
.table-main{
max-height: none !important;
}
.table-responsive {
    overflow-x: auto;
}

/* 全局强制不换行，防止内容挤压 */
.custom-data-table th,
.custom-data-table td {
    white-space: nowrap;
    vertical-align: middle; /* 保证垂直居中 */
}

/* 固定表头最后一列 */
.custom-data-table thead th:last-child {
    position: sticky;
    right: 0;
    z-index: 10;
    background-color: #fff;
    box-shadow: -2px 0 5px rgba(0,0,0,0.05);
    min-width: 200px;
}

/* 固定表格体最后一列 */
.custom-data-table tbody td:last-child {
    position: sticky;
    right: 0;
    z-index: 5;
    background-color: #fff;
    box-shadow: -2px 0 5px rgba(0,0,0,0.05);
    min-width: 200px;
}

/* 确保操作列内的链接/按钮横向排列 */
.custom-data-table tbody td:last-child a {
    display: inline-block;
    margin-right: 5px;
}

/* 针对展开行：取消 sticky，因为展开行是整行 */
.custom-data-table tbody tr[id^="expand-"] td:last-child {
    position: static;
    box-shadow: none;
}

CSS
            );


            $grid->actions(function (Grid\Displayers\Actions $actions) {

                $actions->disableDelete();
                //$actions->disableQuickEdit();
                //$actions->disableEdit();
                $actions->disableView();

                if (Admin::user()->can('user-recharge')) {
                    $actions->append(new \App\Admin\Actions\User\recharge());
                }

                $actions->append(new \App\Admin\Actions\User\auth());

                if (Admin::user()->can('user-edit')) {
                    $actions->append(new \App\Admin\Actions\User\ModifyPassword());
                    $actions->append(new \App\Admin\Actions\User\RestorePassword());

                }

                if (Admin::user()->can('user-pertain')) {
                    $actions->append(new \App\Admin\Actions\Pertain());
                    $actions->append(new \App\Admin\Actions\User\UpdateToAgent());

//                    $actions->append(new \App\Admin\Actions\User\UpdateToPlace());
                }
            });

            if (Admin::user()->can('addSystemUser')) {
                $grid->tools([new AddSystemUser()]);
                $grid->tools([new AddUser()]);
                $grid->tools(new UserCode());
            }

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

            $grid->model()
                ->WithWalletBetRechargeWithdraw($time)
                ->orderByDesc('created_at');

//            if (!request()->has('user_identity')) {
//                $grid->model()->where('user_identity', 1);
//            }

            $grid->column("user_id", "uid");

            $grid->column('operation', '操作')->display(function () {

                $created = $this->created_at;
                $login_time = $this->last_login_time;
                $reg_ip = $this->reg_ip;
                $login_ip = $this->last_login_ip;

                return <<<HTML
<div style="line-height: 22px; font-size:10px;  line-height: 12px;  ">
    <div><b>注册时间：</b>{$created}</div>
    <div><b>登录时间：</b>{$login_time}</div>
    <div><b>注册IP：</b>{$reg_ip}</div>
    <div><b>登录IP：</b>{$login_ip}</div>
</div>
HTML;

            });



//            $grid->pid;



            $grid->column("pid", "上级id")->display(function () {

                $infou = User::select(['user_id', 'pid', 'username', 'user_identity'])
                    ->where('user_id',$this->pid)->first();


                // 如果没有上级 → 直接返回无
                if (!$infou) {
                    return "<div style='font-size:10px;line-height:12px;'>无上级</div>";
                }

                if( $infou->user_identity != 2 ){

                    $iffor = true;
                    $loopnum = 10;
                    while ($iffor){
                        $infou = User::where('user_id',$infou->pid)->first();
                        if( $infou->user_identity == 2 ){
                            $iffor = false;
                        }
                        $loopnum -= 1;
                        if($loopnum<=1){
                            $iffor = false;
                        }
                    }

                }

                return <<<HTML
<div style="line-height: 22px; font-size:10px;  line-height: 12px;  ">
    <div><b>UID：</b>{$infou->user_id}</div>
    <div><b>名称：</b>{$infou->username}</div>

</div>
HTML;

            });


            $grid->column("username")->limit("25", "...");
            $grid->column("email")->limit("25", "...");
            $grid->column("name");


//            $grid->column("is_test");
//            $grid->column("is_test", "是否试玩")->display(function ($is_test) {
//
//
//                if ($is_test == 0) {
//                    $profit_html = "正常";
//                } else {
//                    $profit_html = "试玩";
//                }
//                return $profit_html;
//            })->help("是否试玩");



//            $grid->column('user_identity_text', '身份');
            $grid->column('上级')->display('查看上级...')->expand(Parents::make())->help('显示的第1个用户为直推用户，第2个为间推，第3个是间推的间推，以此类推');



//            $grid->column('expand', '更多信息')->expand(function () {
//                $user = $this;
//                return view('admin.user.detail', [
//                    'user' => $user
//                ]);
//            });




            $grid->status->using(['0' => '禁用', '1' => '启用'])->badge([
                0 => 'danger',
                1 => 'success',
            ]);

            $grid->column('is_w', "提现")->using(['0' => '禁用', '1' => '启用'])->badge([
                0 => 'danger',
                1 => 'success',
            ]);
            $grid->column('is_system', '系统账户')->using([0 => '否', 1 => '是'])->badge([0 => 'danger', 1 => 'success'])->filter(Grid\Column\Filter\In::make([0 => '否', 1 => '是']));
            $grid->column("total_balance", "用户总余额")->display(function ($e) {
                return to_fixed($e, 2);
            })->help("包含余额，提款未处理资金，以及挖坑金额");
            $grid->column("bet_amount", "下单总额")->display(function ($e) {
                return to_fixed($e, 2);
            })->help("实际下注金额/只记录下注金额");
            $grid->column("bet_charge", "下单手续费")->display(function ($e) {
                return to_fixed($e, 2);
            })->help("总计下单扣除手续费");
            $grid->column("bet_profit", "盈亏总额")->display(function ($bet_profit) {
                $bet_profit = to_fixed($bet_profit, 2);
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

            //$grid->fixColumns(0, -1);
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

//                $filter->equal('pid', '代理商UID')->placeholder('输入邀请人UID/代理商UID')->width(3);



                $filter->like('reg_ip', '注册ip')->placeholder('输入注册ip')->width(3);
                $filter->like('last_login_ip', '登录IP')->placeholder('输入登录IP')->width(3);


                $filter->where('agent_id', function ($query) {
                    $referrer = $this->input;
                    $childs = collect(get_childs($referrer))->pluck('user_id')->toArray();
                    $query->whereIn('users.user_id', $childs);
                }, '链上查询')->placeholder('代理商UID')->width(3);
                $filter->where('user_identity', function ($query) {
                    if ($this->input) {
                        $query->where('user_identity', $this->input);
                    }
                })->select([
                    "0" => "全部", 1 => "普通用户", 2 => "一级代理", 3 => '二级代理', 4 => "三级代理"
                ])->width(4);



//                /* -------------------- 追加：账户类型 -------------------- */
//                $filter->equal('is_test', '账户类型')
//                    ->radio([
//                        0 => '正常账户',
//                        1 => '测试账户',
//                    ])
//                    ->default(null)   // 不选中任何选项
//                    ->width(4);


                /* -------------------- 追加：用户状态 -------------------- */
                $filter->equal('status', '用户状态')
                    ->radio([
                        1 => '正常',
                        0 => '冻结',
                    ])
                    ->default(null)
                    ->width(4);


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
