<?php

namespace App\Admin\Controllers;


use App\Admin\Renderable\UserTradeStatistics;
use App\Admin\Renderable\UserWalletExpand;
use App\Models\Admin\AdminLog;
use App\Models\Agent;
use App\Models\SecondUser;
use App\Models\AgentGrade;
use App\Models\Country;
use App\Models\User;
use App\Models\UserGrade;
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

class SecondUserController extends AdminController
{
    protected $title = '秒合约用户管理';

    protected function grid()
    {

        $query = SecondUser::with(['user']);
        //return Grid::make($query, function (Grid $grid) use ($query) {
        return Grid::make($query, function (Grid $grid) use ($query) {

            $grid->disableViewButton();
            $grid->column('user_id', '用户ID');
            $grid->column('user.username', '用户名');
            $grid->column('user.email', '邮箱');
            $grid->column('上级')->display('查看上级...')->expand(function () {
                // 闭包内的 $this 指向当前行的用户模型，可直接获取 user_id
                return Parents::make(["user_id" => $this->user_id]);
            })->help('显示的第1个用户为直推用户，第2个为间推，第3个是间推的间推，以此类推');
            $grid->column('user.status', '用户状态')->display(function ($val) {
                $txt = '<span class="label" style="background:#21b978">正常</span>';
                if ($val == 0) $txt = '<span class="label" style="background:#ea5455">冻结</span>';
                return $txt;
            });
            $grid->column('user.trade_status', '交易状态')->display(function ($val) {
                $txt = '<span class="label" style="background:#21b978">正常</span>';
                if ($val == 0) $txt = '<span class="label" style="background:#ea5455">冻结</span>';
                return $txt;
            });

            $grid->column('result_status', '管控状态')->using([0 => '默认', 1 => '赢', 2=>'输'])->badge([
                0 => 'danger',
                1 => 'success',
                2 => 'success',

            ]);

            $grid->column('num', '盈利概率');

            $grid->column('user.created_at', '创建时间');
//            $grid->column('result_status', '管控状态')->select([0 => '默认', 1 => '赢', 2 => '输'], true);
//            $grid->disableActions();
            $grid->showCreateButton();

            $grid->filter(function (Grid\Filter $filter) {
                $filter->panel();
                $filter->equal('user_id', "用户id")->width(3);

//
//                $filter->where('result_status', function ($query) {
//
//                },'输赢结果')->select([0 => '默认', 1 => '赢', 2=>'输'])->width(4);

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
        return Form::make(new SecondUser(), function (Form $form) {
            // 去除整个工具栏内容
            $form->disableHeader();

            $form->footer(function ($footer) {


                // 去掉`查看`checkbox
                $footer->disableViewCheck();

                // 去掉`继续编辑`checkbox
                $footer->disableEditingCheck();

                // 去掉`继续创建`checkbox
                $footer->disableCreatingCheck();
            });


            $form->text('user_id', '用户id');
            $form->select('result_status', '管控状态')->options([0 => '默认', 1 => '赢',2=>'输']);
            $form->rate('num', '盈利概率')->required();
            $form->old = $form->model()->toArray();
            $form->saved(function (Form $form) {
                $form->new = $form->updates();
                $form->logName = "SecondUser";
                AdminLog::add($form, "设置控盘用户" . ($form->user_id ?: ''));
            });
        });
    }


    public function store()
    {
        return $this->form()->store();
    }

}
