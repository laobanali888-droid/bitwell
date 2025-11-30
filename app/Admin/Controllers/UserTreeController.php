<?php
/*
 * @Descripttion:
 * @version:
 * @Author: GuaPi
 * @Date: 2021-08-17 16:53:38
 * @LastEditors: GuaPi
 * @LastEditTime: 2021-08-27 11:23:33
 */

namespace App\Admin\Controllers;

use App\Models\User;
use Dcat\Admin\Admin;
use Dcat\Admin\Controllers\AdminController;
use Dcat\Admin\Grid;
use App\Admin\Renderable\UserTradeStatistics;
use App\Admin\Renderable\UserWalletExpand;

class UserTreeController extends AdminController
{
    public function grid()
    {
        return Grid::make(new User(), function (Grid $grid) {

            $grid->column('user_id', '用户UID')->bold()->sortable();


//            $grid->column('avatar', '头像')->image('', 50, 50);

            $grid->column('avatar', '头像')->display(function ($url) {
                if (!$url) return '-';

                return <<<HTML
<img src="{$url}" data-url="{$url}" class="recharge-img"
     style="width:50px;height:50px;border-radius:4px;cursor:pointer;">
HTML;
            });




            $grid->column('username', '用户名')->append(function () {
                $count = collect(User::getChilds($this->user_id))->count();
                return "（{$count}）";
            })->tree(true, false);
            $grid->column('phone', '电话');
            $grid->column('email', '邮箱地址');
            $grid->column('统计')->display('统计')->expand(UserTradeStatistics::make());
            $grid->column('资产')->display('资产')->expand(UserWalletExpand::make());
            $grid->column('identity', '身份')->display(function () {
                if ($this->is_agency == 1) $iden[] = '代理商';
                if ($this->is_place == 1) $iden[] = '渠道商';
                return $iden ?? [];
            })->label();

            $grid->created_at('注册时间');
            $grid->disableActions();
            $grid->filter(function ($filter) {
                $filter->equal('user_id', '用户UID')->width(3);
                $filter->equal('phone', '电话')->width(3);
                $filter->like('username', '用户名')->width(3);
            });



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
}
