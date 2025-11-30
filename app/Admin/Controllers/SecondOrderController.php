<?php

namespace App\Admin\Controllers;


use App\Admin\Renderable\UserTradeStatistics;
use App\Admin\Renderable\UserWalletExpand;
use App\Models\Admin\AdminLog;
use App\Models\Agent;
use App\Models\SecondOrder;
use App\Models\SecondConfig;
use App\Models\AgentGrade;
use App\Models\Country;
use App\Models\User;
use App\Models\UserGrade;
use Dcat\Admin\Admin;
use Dcat\Admin\Form;
use Dcat\Admin\Grid;
use Dcat\Admin\Show;
use Dcat\Admin\Controllers\AdminController;
use Dcat\Admin\Widgets\Alert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Admin\Actions\User\AddSystemUser;
use App\Admin\Actions\User\AddUser;
use App\Admin\Renderable\Parents;

class SecondOrderController extends AdminController
{
    protected $title = '秒合约订单管理';

    public function statistics($query)
    {
        // 统计总单
        $total = $query->count();
        $profit = $query->sum('profit');
        $amount = $query->sum('amount');
        global $con;
        $con = "<code style='margin: 0 3px'>总单数： $total </code>  <code style='margin: 0 3px'>总购买金额： $amount </code> <code style='margin: 0 3px'>总收益： $profit </code>";


        $query
            ->get()
            ->groupBy('contractpair.contract_coin_name')
            ->each(function ($v, $k) {

                global $con;
                $con .= "<code style='margin: 0 3px'> {$k}  收益：" . $v->sum('profit') . "</code>";
            });
        return Alert::make($con, '统计')->info();
    }

    protected function grid()
    {
        $query = SecondOrder::with(['user', 'contractpair', 'second'])->orderBy('id', 'desc');
        //return Grid::make($query, function (Grid $grid) use ($query) {
        return Grid::make($query, function (Grid $grid) use ($query) {
            Admin::script(
                <<<JS
// 手动刷新按钮
$('.btn-refresh').on('click', function () {
    Dcat.reload();
});

// 自动刷新功能
var autoRefreshTimer = null;
var countdownTimer = null;
var currentRefreshSeconds = 0;
// 保存设置到本地存储
function saveRefreshSetting(seconds) {
    localStorage.setItem('second_order_auto_refresh', seconds);
}

// 从本地存储加载设置
function loadRefreshSetting() {
    return localStorage.getItem('second_order_auto_refresh') || '30';
}

// 更新倒计时显示
function updateCountdownDisplay(seconds) {
    var countdownElement = $('.refresh-countdown');
    if (countdownElement.length && seconds > 0) {
        countdownElement.text(seconds + '秒后刷新');
        countdownElement.show();
    } else {
        countdownElement.hide();
    }
}

// 开始倒计时
function startCountdown(seconds) {
    // 清除现有倒计时
    if (countdownTimer) {
        clearInterval(countdownTimer);
        countdownTimer = null;
    }
    
    var countdown = seconds;
    updateCountdownDisplay(countdown);
    
    countdownTimer = setInterval(function() {
        countdown--;
        updateCountdownDisplay(countdown);
        
        if (countdown <= 0) {
            clearInterval(countdownTimer);
            countdownTimer = null;
        }
    }, 1000);
}

// 初始化自动刷新
function initAutoRefresh() {
    var savedSeconds = parseInt(loadRefreshSetting());
    
    // 设置选择器值
    $('.auto-refresh-select').val(savedSeconds);
    
    // 启动自动刷新
    if (savedSeconds > 0) {
        setupAutoRefresh(savedSeconds);
    }
}
// 页面加载完成后初始化
$(document).ready(function() {
    initAutoRefresh();
});

function setupAutoRefresh(seconds) {
    // 清除现有计时器
    if (autoRefreshTimer) {
        clearInterval(autoRefreshTimer);
        autoRefreshTimer = null;
    }
    
        // 清除倒计时
    if (countdownTimer) {
        clearInterval(countdownTimer);
        countdownTimer = null;
    }
    
    currentRefreshSeconds = seconds;
    
    // 设置新计时器
    if (seconds > 0) {
         startCountdown(seconds);
        autoRefreshTimer = setInterval(function() {
            Dcat.reload();
        }, seconds * 1000);
    }
}

// 初始化自动刷新选择器
$('.auto-refresh-select').on('change', function () {
    var seconds = parseInt($(this).val());
    
     // 保存设置到本地存储
    saveRefreshSetting(seconds);
    
    setupAutoRefresh(seconds);
    
    if (seconds > 0) {
        Dcat.success('已开启自动刷新：' + seconds + '秒');
    } else {
        Dcat.success('已关闭自动刷新');
    }
});

// 页面卸载时清理计时器
$(window).on('beforeunload', function() {
      if (autoRefreshTimer) {
        clearInterval(autoRefreshTimer);
    }
    if (countdownTimer) {
        clearInterval(countdownTimer);
    }
});

// 处理Dcat Admin的页面切换
$(document).on('pjax:start', function() {
    if (autoRefreshTimer) {
        clearInterval(autoRefreshTimer);
    }
    
    if (countdownTimer) {
        clearInterval(countdownTimer);
    }
});
// 处理页面可见性变化 - 当页面重新激活时重新计算倒计时
document.addEventListener('visibilitychange', function() {
    if (!document.hidden && currentRefreshSeconds > 0) {
        // 页面重新可见，重新开始倒计时
        startCountdown(currentRefreshSeconds);
    }
});
JS
            );

            // 添加定时刷新功能 - 每30秒自动刷新一次
            $grid->setRefresh(30); // 30秒刷新一次

            // 或者使用以下方式自定义刷新按钮和选项
            $grid->tools(function ($tools) {


                // 添加自动刷新选项
                $tools->append('
                    <div class="btn-group pull-right" style="margin-right: 10px">
                        <select class="form-control auto-refresh-select" style="width: 120px; height: 31px;">
                            <option value="">手动刷新</option>
                            <option value="10">10秒刷新</option>
                            <option value="30" selected>30秒刷新</option>
                            <option value="60">60秒刷新</option>
                            <option value="120">2分钟刷新</option>
                        </select>
                    </div>
                ');

                // 添加倒计时显示
                $tools->append('
                    <div class="pull-right" style="margin-right: 10px; line-height: 31px;">
                        <span class="refresh-countdown" style="color: #1890ff; font-weight: bold; display: none;"></span>
                    </div>
                ');
            });

            $grid->header(function () use ($grid, $query) {
                $grid->model()->getQueries()->unique()->each(function ($v) use ($query) {
                    if (in_array($v['method'], ['paginate', 'get', 'orderBy', 'orderByDesc'], true)) return;
                    call_user_func_array([$query, $v['method']], $v['arguments'] ?? []);
                });
                return $this->statistics($query);
            });

            $grid->disableActions();

            $grid->disableCreateButton();

            $grid->toolsWithOutline();
            $grid->column('user_id', '用户ID');
            $grid->column('user.username', '用户名')->display(function () {
                return User::getUserName($this->user_id);

            });
            $grid->column('id', '订单编号');
            $grid->column('contractpair.contract_coin_name', '交易对');
            $grid->column('amount', '购买金额');
            $grid->column('second.seconds', '秒数')->display(function ($val) {
                return '<span class="label" style="background:#3085d6">' . $val . '</span>';
            });
            $grid->column('expected', '方向')->display(function ($val) {
                return $val ? '<span class="label" style="background:#21b978">买涨</span>' : '<span class="label" style="background:#ea5455">买跌</span>';
            });
            $grid->column('order_price', '下单点位');
            $grid->column('close_price', '平仓点位');
            $grid->column('close_status', '平仓状态')->display(function ($val) {
                return $val ? '未平仓' : '<span class="label" style="background:#21b978">已平仓</span>';
            });

            $grid->column('result_status', '结果状态')->display(function ($val) {
                $txt = '<span class="label" style="background:#3085d6">未知</span>';
                if ($val == 1) $txt = '<span class="label" style="background:#21b978">赢</span>';
                if ($val == 2) $txt = '<span class="label" style="background:#ea5455">输</span>';
                return $txt;
            });
            $grid->column('charge', '手续费');
            $grid->column('profit', '收益');
            $grid->column('updated_at', '平仓时间');
            $grid->column('created_at', '创建时间');
            $grid->column('control_status', '管控状态')
                ->if(function ($column) {
                    if ($this->result_status === 0) {
                        $column->select([0 => '默认', 1 => '赢', 2 => '输'], true);
                    } else {
                        $column->display(function () {
                            return "-";
                        });

                    }

                });

            $grid->disableViewButton();
            //$grid->disableActions();
//            $grid->showCreateButton();

            $grid->filter(function (Grid\Filter $filter) {
                $filter->panel();
                $filter->equal('user_id', '用户ID')->width(2);
                $filter->equal('user.username', '用户名')->width(2);
                $filter->equal('contractpair.contract_coin_name', '交易对')->width(2);
                $filter->where('user.pid', function ($query) {
                    $referrer = $this->input;
                    $id = User::query()->where('id', $referrer)->value('id');
                    $query->where('users.pid', $id);
                }, '直属代理')->width(3);

                $filter->equal('close_status', "平仓状态")->select(["已平仓", "已平仓"])->width(3);
                $filter->whereBetween('created_at', function ($q) {

                    $time = request()->input("created_at");
                    if (empty($time["end"])) {
                        $time["end"] = $time["start"] . ' 23:59:59';
                    } else {
                        $time["end"] = $time["end"] . ' 23:59:59';
                    }
                    $time["start"] = $time["start"] . ' 00:00:00';
                    $q->whereBetween('created_at', $time);
                })->date()->width(3);
            });
        });
    }

    /**
     * Make a form builder.
     *
     * @return Form
     */
    protected function form()
    {
        return Form::make(SecondOrder::with(['user', 'tradepair', 'second']), function (Form $form) {
            $form->text('user.username', '用户名');
            $form->text('id', '订单编号');
            $form->text('tradepair.pair_name', '交易对');
            $form->text('amount', '购买金额');
            $form->text('second.seconds', '秒数');
            $form->select('expected', '方向')->options([1 => '买涨', 0 => '买跌']);
            $form->text('order_price', '下单点位');
            $form->text('close_price', '平仓点位');
            $form->text('profit', '收益');
            $form->select('close_status', '平仓状态')->options([1 => '未平仓', 0 => '已平仓']);
            $form->select('result_status', '结果状态')->options([0 => '默认', 1 => '赢', 2 => '输']);
            $form->select('control_status', '管控状态')->options([0 => '默认', 1 => '赢', 2 => '输']);

        });
    }

    public function randomFloat($min = 0, $max = 1)
    {
        $num = $min + mt_rand() / mt_getrandmax() * ($max - $min);
        return sprintf("%.2f", $num);
    }

    public function update($id)
    {
        $control_status = request()->input('control_status');
        $offset = $this->randomFloat(1.1000, 1.5000);
        //return $offset;
        $order = SecondOrder::where('id', $id)->first();
        $order->timestamps = false;
        $conf = SecondConfig::where('id', $order->second_id)->first();
        $profit = $conf->profit_rate / 100 * $order->amount;
        //$org->order_price;
        if (request()->ajax() && !request()->pjax()) {
//            if ($control_status == 2 && $order->expected == 1) {
//                SecondOrder::where('id', $id)->update(['close_status' => 0, 'result_status' => 2, 'control_status' => 2, 'close_price' => $orer->order_price - $offset, 'profit' => -$profit]);
//                $order->fill(['close_status' => 0, 'result_status' => 2, 'control_status' => 2, 'close_price' => $order->order_price - $offset, 'profit' => -$profit]);
//                $order->save();
//            }
//            if ($control_status == 2 && $order->expected == 0) {
//                SecondOrder::where('id', $id)->update(['close_status' => 0, 'result_status' => 2, 'control_status' => 2, 'close_price' => $order->order_price + $offset, 'profit' => -$profit]);
//                $order->fill(['close_status' => 0, 'result_status' => 2, 'control_status' => 2, 'close_price' => $order->order_price + $offset, 'profit' => -$profit]);
//                $order->save();
//            }
//            if ($control_status == 1 && $order->expected == 1) {
//                SecondOrder::where('id', $id)->update(['close_status' => 0, 'result_status' => 1, 'control_status' => 1, 'close_price' => $order->order_price + $offset, 'profit' => $profit]);
//                $order->fill(['close_status' => 0, 'result_status' => 1, 'control_status' => 1, 'close_price' => $order->order_price + $offset, 'profit' => $profit]);
//                $order->save();
//            }
//
//            if ($control_status == 1 && $order->expected == 0) {
//                SecondOrder::where('id', $id)->update(['close_status' => 0, 'result_status' => 1, 'control_status' => 1, 'close_price' => $order->order_price - $offset, 'profit' => $profit]);
//                $order->fill(['close_status' => 0, 'result_status' => 1, 'control_status' => 1, 'close_price' => $order->order_price - $offset, 'profit' => $profit]);
//                $order->save();
//            }
//
//            if ($control_status == 0) {
//                $order->control_status = 0;
//                $order->save();
//                //SecondOrder::where('id',$id)->update(['control_status'=>0]);
//            }

            $order->control_status = $control_status;
            $order->save();

            $arr = [0 => '默认', 1 => '赢', 2 => '输'];
            AdminLog::add("控盘设置 订单id {$id}", "设置{$arr[$control_status]}");

        }
    }
}
