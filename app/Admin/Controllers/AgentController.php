<?php
/*
 * @Descripttion: 
 * @version: 
 * @Author: GuaPi
 * @Date: 2021-07-29 10:40:49
 * @LastEditors: GuaPi
 * @LastEditTime: 2021-08-25 09:59:49
 */


namespace App\Admin\Controllers;

use App\Admin\Actions\Agent\ChangeStatus;
use App\Admin\Renderable\Parents;
use App\Admin\Renderable\UserTeamTree;
use App\Models\Admin\AdminLog;
use App\Models\Agent;
use App\Models\AgentGrade;
use App\Models\Recharge;
use App\Models\SecondOrder;
use App\Models\User;
use App\Models\UserWallet;
use App\Models\Withdraw;
use Dcat\Admin\Admin;
use Dcat\Admin\Form;
use Dcat\Admin\Grid;
use Dcat\Admin\Show;
use App\Models\AgentUser;

use App\Admin\Actions\Agent\DeleteAgent;
use App\Admin\Actions\Agent\ToBePlace;
use App\Admin\Renderable\TradeStatistics;
use Illuminate\Support\Facades\DB;
use function Denpa\Bitcoin\to_fixed;

class AgentController extends \Dcat\Admin\Controllers\AdminController
{
    protected $title = "代理商列表";
    protected $user_identity_text = [
        2 => "一级代理", 3 => '二级代理', 4 => "三级代理"
    ];

    public function grid()
    {

        $user_identity_text = $this->user_identity_text;
        return Grid::make(Agent::with('agent_user'), function (Grid $grid) use ($user_identity_text) {
            $allChildren = Agent::with('agent_user')->get()->mapWithKeys(function ($user) {
                $ids = collect(User::getChilds($user->user_id))->pluck('user_id')->push($user->user_id);
                return [$user->user_id => $ids];
            });

            $grid->model()->orderByDesc('user_id');

            $grid->actions(function (Grid\Displayers\Actions $actions) {
                $actions->disableDelete();
                $actions->disableQuickEdit();
                $actions->disableView();
                if ($actions->row->status == 0) {
                    $actions->append(new ChangeStatus());
                };
                $actions->append(new DeleteAgent());
//                $actions->append(ToBePlace::make()->canClick($this->is_place == 0));
            });
            $grid->disableCreateButton();
            $grid->disableDeleteButton();
            $grid->column('user_id', '代理商UID')->sortable()->link(function ($v) {
                return admin_url('/users/', [$v]);
            }, '');
            $grid->column('agent_user.username', '代理账号')->help('用于登录渠道商/代理商后台的用户名');
            $grid->column('agent_user.name', '代理姓名')->help('代理商/渠道商姓名');
            $grid->column('user_identity', '代理等级')->display(function ($e) use ($user_identity_text) {

                return $user_identity_text[$e];
            });
            $grid->column('上级')->display(function () {
                if (!$this->pid) {
                    return "-";
                }
                return User::find($this->pid)->username;
            })->expand(Parents::make())->help('显示的第1个用户为直推用户，第2个为间推，第3个是间推的间推，以此类推');

            $grid->column("referrer", "上级代理UID");
            $grid->column('invite_code', '邀请码')->copyable();

            $grid->column("下级数量")->append(function () use ($allChildren) {

                $count = $allChildren[$this->user_id]->count() - 1; // 计算团队人数
                // 非会员：直接返回数字
                return "{$count}";
            })->tree(true, false);

            $grid->column("直属用户")->append(function () use ($allChildren) {

                $count = User::query()->whereIn('user_id', $allChildren[$this->user_id])->where("is_agency", 0)->count();
                $count = $count ?? 0;
                $admin_url = admin_url();
//                return "<a href=\"{$admin_url}/users?agent_id=$this->user_id&user_identity=1\" target='_blank'>查看会员($count)</a>"; // 跳转链接;
                return "<a href=\"{$admin_url}/users?agent_id=$this->user_id&user_identity=1\">查看会员($count)</a>"; // 跳转链接;
            });

            $grid->column("total_balance", "用户总余额")->display(function () use ($allChildren) {
                $total_balance = UserWallet::query()
                    ->selectRaw('SUM(usable_balance + freeze_balance) AS total_balance')
                    ->where('coin_name', 'USDT')
                    ->whereIn('user_id', $allChildren[$this->user_id])
                    ->value("total_balance");
                $total_balance = $total_balance ?? 0;
                return to_fixed($total_balance, 2) ?? 0;
            });
            $time = request()->input("时间");
            if ($time) {
                if (empty($time["end"])) {
                    $time["end"] = $time["start"] . ' 23:59:59';
                } else {
                    $time["end"] = $time["end"] . ' 23:59:59';
                }
                $time["start"] = $time["start"] . ' 00:00:00';
            }
            $grid->column("bet_amount", "下单总额/下单手续费/盈亏总额")->display(function () use ($allChildren, $time) {
                $sql = SecondOrder::query()
                    ->selectRaw('SUM(amount) AS bet_amount, SUM(charge) AS bet_charge,SUM(profit) as  bet_profit')
                    ->whereIn('user_id', $allChildren[$this->user_id]);
                if ($time) {
                    $sql->whereBetween('created_at', $time);
                }
                $total_balance = $sql->first();
                $bet_amount = $total_balance->bet_amount ?? 0;
                $bet_charge = $total_balance->bet_charge ?? 0;
                $bet_profit = $total_balance->bet_profit ?? 0;


                $bet_amount = to_fixed($bet_amount, 2);
                $bet_charge = to_fixed($bet_charge, 2);
                $bet_profit = to_fixed($bet_profit, 2);

                if ($bet_profit > 0) {
                    $profit_html = "<span style='color: green; font-weight: bold;'>+{$bet_profit}</span>";
                } elseif ($bet_profit < 0) {
                    $profit_html = "<span style='color: red; font-weight: bold;'>{$bet_profit}</span>";
                } else {
                    $profit_html = "<span>{$bet_profit}</span>";
                }
                return "{$bet_amount}/{$bet_charge}/{$profit_html}";
            });

            $grid->column("total_recharge_all", "充值总额")->display(function () use ($allChildren, $time) {
                $sql = Recharge::query()
                    ->selectRaw('SUM(amount) AS total_recharge_all')
                    ->where('coin_id', 1)
                    ->where('status', 1) // 可选：仅成功充值
                    ->whereIn('user_id', $allChildren[$this->user_id]);
                if ($time) {
                    $sql->whereBetween('created_at', $time);
                }
                $total_balance = $sql->value("total_recharge_all");
                return $total_balance ?? 0;
            });

            $grid->column("total_recharge_actual", "实际充值总额")->display(function () use ($allChildren, $time) {
                $sql = Recharge::query()
                    ->selectRaw('SUM(amount) AS total_recharge_all')
                    ->where('coin_id', 1)
                    ->where('status', 1) // 可选：仅成功充值
                    ->where('type', 1)
                    ->whereIn('user_id', $allChildren[$this->user_id]);
                if ($time) {
                    $sql->whereBetween('created_at', $time);
                }
                $total_balance = $sql->value("total_recharge_all");
                return $total_balance ?? 0;
            });

            $grid->column("total_withdraw_all", "提款总额")->display(function () use ($allChildren, $time) {
                $sql = Withdraw::query()
                    ->selectRaw('SUM(amount) AS total_recharge_all')
                    ->whereIn('user_id', $allChildren[$this->user_id]);
                if ($time) {
                    $sql->whereBetween('created_at', $time);
                }
                $total_balance = $sql->value("total_recharge_all");
                return $total_balance ?? 0;
            });

            $grid->column("total_withdraw_actual", "实际提款总额")->display(function () use ($allChildren, $time) {
                $sql = Withdraw::query()
                    ->selectRaw('SUM(amount) AS total_recharge_all')
                    ->where('status', 1)
                    ->whereIn('user_id', $allChildren[$this->user_id]);
                if ($time) {
                    $sql->whereBetween('created_at', $time);
                }
                $total_balance = $sql->value("total_recharge_all");
                return $total_balance ?? 0;
            });

            $grid->column('agent_user.status', '状态')->using(AgentUser::$userStatusMap)->dot([0 => 'danger', 1 => 'success']);
            $grid->column('agent_user.created_at', '创建时间');
            $grid->filter(function (Grid\Filter $filter) use ($user_identity_text) {
                $filter->panel();
                $filter->whereBetween('时间', function ($q) {
                })->date()->width(3);
                $filter->equal('user_identity', "代理等级")->select($user_identity_text)->width(3);
                $filter->equal('user_id', '代理商UID')->width(3);
                $filter->like("agent_user.username", "代理商名称")->width(3);
            });
        });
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
        return Show::make($id, new Agent(), function (Show $show) {
            $show->user_id;
            $show->account;
            $show->account_type;
            $show->username;
            $show->pid;

            $show->path;
            $show->country_code;
            $show->phone;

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
        $user_identity_text = $this->user_identity_text;
        return Form::make(Agent::with('agent_user'), function (Form $form) use ($user_identity_text) {
            if ($form->isEditing()) {
                $form->hidden('user_id')->readOnly();
            }
            $form->radio('user_identity', '代理等级')->options($user_identity_text)->default(2);

            $form->text('agent_user.username', '登录账户')->required()->help('用户登录代理后台的账户');
            $form->text('agent_user.name', '姓名')->required()->help('登记代理姓名');
            if ($form->isEditing()) {
                $form->text('invite_code', '邀请码')->disable();
            } else {
                $form->text('invite_code', '邀请码')->disable()->value(User::gen_invite_code())->rules('required');
            }

            $form->hidden('pid', '上级UID');
//            $form->text('referrer', '上级代理商UID');
            $form->hidden('agent_user.rebate_rate', '默认返佣比率')->required();
//            $form->radio('agent_user.rebate_rate_exchange', '详细设置')
//                ->when(1, function (Form $form) {
//                    $form->rate('agent_user.rebate_rate_exchange', '币币返佣比率');
//                    $form->rate('agent_user.rebate_rate_subscribe', '申购返佣比率');
//                    $form->rate('agent_user.rebate_rate_contract', '合约返佣比率');
//                    $form->rate('agent_user.rebate_rate_option', '期权返佣比率');
//                })->options([0 => '隐藏', 1 => '显示'])->default(0);
//            $form->image("agent_user.avatar", "头像")->rules('required:users,avatar')->autoUpload();

            if ($form->isCreating()) {
                $form->password('agent_user.password', "密码")->required();
                $form->hidden('referrer')->value(0);
                $form->hidden('username');
                $form->hidden('account');
                $form->hidden('password');
                $form->hidden('reg_ip');
                $form->hidden('deep')->value(0);
                $form->hidden('is_agency')->value(1);
            } else {
                $form->password('agent_user.password', "密码")->placeholder('留空则不修改');
            }

            if ($form->isEditing()) {
                $old = $form->model()->toArray() + $form->model()->toArray()['agent_user'];
                unset($old["agent_user"]);
                $form->old = $old;
            }


            $form->saving(function (Form $form) use ($user_identity_text) {

                if ($form->isEditing() && blank($form->agent_user['password'])) { //如果密码为空
                    $form->deleteInput('agent_user.password');
                }
                $form->is_agency = 1; # 1:标记为代理商
                if (User::isInviteCodeExist($form->code, $form->user_id)) {
                    return $form->error('邀请码已存在');
                }
                if (AgentUser::isUsernameExist($form->agent_user['username'], $form->user_id)) {
                    return $form->error('登录账户已存在');
                }

                // 新建代理时的额外处理
                if ($form->isCreating()) {
                    $password = bcrypt($form->agent_user['password']);
                    // 生成初始用户数据
                    $form->username = $form->agent_user['username']; // 用户名和代理账号相同
                    $form->account = $form->agent_user['username'];
                    $form->password = $password;
                    $form->status = 1; // 默认启用
                    $form->reg_ip = request()->ip();


                    // 验证上级用户是否存在（如果填写了 pid）
                    if (!blank($form->pid) && $form->pid != 0) {
                        $agent = User::query()->where('user_id', $form->pid)->first();

                        if (blank($agent)) {
                            return $form->error('上级用户不存在');
                        }

                        if ($agent->user_identity >= $form->user_identity) {

                            return $form->error("代理等级设置有误：选择的等级【{$user_identity_text[$form->user_identity]}】高于上级代理【{$user_identity_text[$agent->user_identity]}】，请重新选择");;
                        }
                        // 设置 referrer 为上级代理
                        $form->referrer = $form->pid;
                    } else {
                        // pid 为空时设置为 0
                        $form->pid = 0;
                        $form->referrer = 0;
                    }
                }


            });

            $form->saved(function (Form $form) {


                if ($form->isCreating()) {
                    $id = $form->getKey();


                    // 分配代理角色权限

                    DB::table('agent_admin_role_users')->updateOrInsert(["role_id" => 2, "user_id" => $id]);

                    AdminLog::add("新建代理商", "代理商" . $form->agent_user['username']);
                } else {
                    // 编辑时的日志记录

                    $new = $form->updates() + $form->updates()["agent_user"];
                    unset($new["agent_user"]);

                    $form->new = $new;

                    $form->logName = "agent";

                    AdminLog::add($form, "代理商" . ($form->agent_user['username'] ?: ''));
                }


            });
        });
    }
}
