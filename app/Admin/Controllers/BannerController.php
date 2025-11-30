<?php

namespace App\Admin\Controllers;

use App\Models\Banner;
use Dcat\Admin\Admin;
use Dcat\Admin\Form;
use Dcat\Admin\Grid;
use Dcat\Admin\Show;
use Dcat\Admin\Controllers\AdminController;

class BannerController extends AdminController
{
    /**
     * 轮播图和图标管理
     *
     * @return Grid
     */
    protected function grid()
    {
        return Grid::make(new Banner(), function (Grid $grid) {
            //            $grid->model()->where("location_type",1);
            $grid->id->sortable();

//            $grid->imgurl->image('', 50, 50);


            $grid->column('imgurl', '图片')->display(function ($url) {
                if (!$url) return '-';


                $url = getFullPath($url);

                return <<<HTML
<img src="{$url}" data-url="{$url}" class="recharge-img"
     style="width:50px;height:50px;border-radius:4px;cursor:pointer;">
HTML;
            });




            $grid->location_type->using(Banner::$locationTypeMap)->label();
            $grid->tourl;
            $grid->tourl_type->using(Banner::$tourlTypeMap)->label();
            $grid->status->switch();
            $grid->order;
            $grid->created_at->sortable();
            //            $grid->updated_at->sortable();

            $grid->filter(function (Grid\Filter $filter) {
                $filter->equal('id');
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

    /**
     * Make a show builder.
     *
     * @param mixed $id
     *
     * @return Show
     */
    protected function detail($id)
    {
        return Show::make($id, new Banner(), function (Show $show) {
            $show->id;
            $show->imgurl;
            $show->location_type;
            $show->tourl;
            $show->tourl_type;
            $show->status;
            $show->order;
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
        return Form::make(new Banner(), function (Form $form) {
            $form->display('id');
            $form->select('location_type')->options(Banner::$locationTypeMap)->default(1);
            $form->select('tourl_type')->options(Banner::$tourlTypeMap)->default(0);
            $form->switch('status')->default(1);
            $form->number('order')->default(1);
            $form->text('tourl')->default('#');
            $form->hasMany('translations', '图片', function (Form\NestedForm $form) {

                $lang = [
                    'en' => '英',
                    'zh-CN' => '中',
                    "zh-TW" => "繁体",
                    'kor' => '韩文',
                    'jp' => '日文',
                    'de' => '德文',
                    'it' => '意大利文',
                    'nl' => '荷兰文',
                    'pl' => '波兰文',
                    'pt' => '葡萄牙文',
                    'spa' => '西班牙文',
                    'swe' => '瑞典文',
                    'tr' => '土耳其文',
                    'uk' => '乌克兰文',
                ];

                $form->select('locale')->options($lang)->default('zh-CN')->label();
                $form->image('imgurl')->uniqueName()->autoUpload();
            });

            //            $form->saving(function(Form $form){
            //                if( blank($form->location_type)) return $form->error("请选择显示的位置");
            //            });


        });
    }
}
