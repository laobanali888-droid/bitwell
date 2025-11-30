<?php
/*
 * @Author: your name
 * @Date: 2021-06-01 15:30:15
 * @LastEditTime: 2021-08-14 11:28:04
 * @LastEditors: GuaPi
 * @Description: In User Settings Edit
 * @FilePath: \Dcat\app\Admin\Controllers\RechargeManualController.php
 */

namespace App\Admin\Controllers;

use App\Admin\Actions\Recharge\Pass;
use App\Admin\Actions\Recharge\RPass;
use App\Admin\Repositories\RechargeManual;
use App\Admin\Actions\Recharge\Agree;
use App\Admin\Actions\Recharge\Reject;
use App\Models\Admin\AdminLog;
use App\Models\User;
use App\Models\WalletInfo;
use Dcat\Admin\Form;
use Dcat\Admin\Grid;
use Dcat\Admin\Show;
use Dcat\Admin\Widgets\Card;
use Dcat\Admin\Controllers\AdminController;
use Dcat\Admin\Admin;


class RechargeManualController extends AdminController
{
    protected $translation = 'recharge-manual';

    /**
     * Make a grid builder.
     *
     * @return Grid
     */
    protected function grid()
    {
        return Grid::make(new RechargeManual(), function (Grid $grid) {
            $map = WalletInfo::query()->pluck("name", 'address');
            $grid->model()->orderByDesc('id');
            $grid->model()->with(['user']);
            $grid->disableCreateButton();
            $grid->actions(function (Grid\Displayers\Actions $actions) {
                $actions->disableDelete();
                $actions->disableEdit();
                $actions->disableQuickEdit();
                $actions->disableView();
                // if ($this->status === 0) {
                $actions->append(new RPass());
//                $actions->append(new Agree());
//                $actions->append(new Reject());
//                $actions->append(new Pass());
                // }
            });
            $grid->enableDialogCreate();
            $grid->withBorder();
            $grid->export();
            $grid->id->sortable();
            $grid->uid;
            $grid->column('user.account', admin_trans_field('user_account'))->display(function ($account) {
                $user = User::find($this->uid);
                if (!$user) {
                    return '';
                }

                $name = $user->account;
                if (!blank($user->name)) {
                    $name .= "[{$user->name}]";
                }

                // 如果有上级用户，用多个空格分隔
                if ($user->pid) {
                    $puser = User::find($user->pid);
                    if ($puser) {
                        $pname = $puser->account;
                        if (!blank($puser->name)) {
                            $pname .= "[{$puser->name}]";
                        }
                        $name .= "    |    {$pname}";
                    }
                }

                return $name;
            });
            $grid->column('name', '链');
            $grid->column('account', '充值钱包地址');
            $grid->column('price', '单价');
            $grid->num->display(function ($num) {

                $num2 = PriceCalculate($this->price, '*', $num, 6);
                return "$num [$num2 U]";
            });
            $grid->column('dznum', '到账金额')->display(function ($dznum) {
                if ($dznum) {
                    $num2 = PriceCalculate($this->price, '*', $dznum, 6);
                    return "$dznum [$num2 U]";
                } else {
                    return "-";
                }

            });
//
//
//            $grid->image->image('', '50', '50');



            $grid->column('image', '图片')->display(function ($url) {
                if (!$url) return '-';

                return <<<HTML
<img src="{$url}" data-url="{$url}" class="recharge-img"
     style="width:50px;height:50px;border-radius:4px;cursor:pointer;">
HTML;
            });




            $grid->status->using([0 => '待审核', 1 => '通过', 2 => '拒绝'])->badge([0 => 'primary', 1 => 'success', 2 => 'danger'])->filter(Grid\Column\Filter\In::make([0 => '未处理', 1 => '审核通过', '驳回']));;
            $grid->created_at->sortable();
//            $grid->updated_at->sortable();

//            $grid->quickSearch(['id', 'uid'])->placeholder('搜索...');
            $grid->filter(function (Grid\Filter $filter) {
                $filter->panel();
                $filter->equal('uid', "uid")->width(3);
                $filter->like('user.account', "用户名")->width(3);
                $filter->equal('name', '链')->width(3);
                $filter->equal('account', '充值钱包地址')->width(3);

                $filter->where('status', function ($query) {
                    if ($this->input != -1) {
                        $query->where('status', $this->input);
                    }
                })->select(["-1" => "全部", 0 => '待审核', 1 => '通过', 2 => '拒绝'])->width(4);

            });
            $grid->showQuickEditButton();






            Admin::script(<<<'JS'
// 动态创建 modal（如果不存在）
if (!$('#imgPreviewModal').length) {
    $('body').append(`
        <div class="modal fade" id="imgPreviewModal" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered" style="max-width:700px;">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title">图片预览</h5>
                <button type="button" class="close" data-dismiss="modal">
                  <span>&times;</span>
                </button>
              </div>
              <div class="modal-body" style="text-align:center;">
                <img id="modalImage" src="" style="max-width:100%;border-radius:6px;">
              </div>
            </div>
          </div>
        </div>
    `);
}

// 点击图片事件（事件委托）
$(document).off('click', '.recharge-img').on('click', '.recharge-img', function () {
    let url = $(this).data('url');

    $('#modalImage').attr('src', url);
    $('#imgPreviewModal').modal('show');
});
JS);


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
        return Show::make($id, new RechargeManual(), function (Show $show) {
            $show->field('id');
            $show->field('uid');
            $show->field('account');
            $show->field('num');
            $show->field('image');
            $show->field('status');
            $show->field('created_at');
            $show->field('updated_at');
        });
    }

    /**
     * Make a form builder.
     *
     * @return Form
     */
    protected function form()
    {
        return Form::make(new RechargeManual(), function (Form $form) {
            $form->footer(function ($footer) {

                // 去掉`重置`按钮
//                $footer->disableReset();

                // 去掉`提交`按钮
//                $footer->disableSubmit();

                // 去掉`查看`checkbox
                $footer->disableViewCheck();

                // 去掉`继续编辑`checkbox
                $footer->disableEditingCheck();

                // 去掉`继续创建`checkbox
                $footer->disableCreatingCheck();
            });
            $form->disableHeader();


            $form->ignore(['username']);
            $form->hidden('id');
            $form->hidden('uid');
            $uid = $form->model()->uid;
            $num = $form->model()->num;
            $dznum = $form->model()->dznum;
            $status = $form->model()->status;


            $name = User::getUserName($uid);

            $form->display("username", "账号")->value($name);
            $form->display('account', '充值地址')->disable();
            $form->image('image')->disable();
            $form->display('num');
            $form->number('dznum', "到账金额")->value($dznum);

            $form->radio('status')->options(\App\Models\RechargeManual::$statusMap);

            $form->old = $form->model()->toArray();
            $form->saved(function (Form $form) use ($name) {
                $form->new = $form->updates();
                $form->logName = "Recharge";
                AdminLog::add($form, "充值订单 id{$form->id}  用户" . ("$name->username" ?: ''));
                if ($form->new["status"] == 1) {
                    (new \App\Models\RechargeManual())->agree($form->id);
                }

            });


        });
    }
}
