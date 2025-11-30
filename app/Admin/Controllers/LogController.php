<?php

namespace App\Admin\Controllers;

use App\Admin\Repositories\AdminLog;
use Dcat\Admin\Controllers\AdminController;
use Dcat\Admin\Grid;
use Dcat\Admin\Layout\Content;
use Dcat\Admin\Models\OperationLog as OperationLogModel;
use App\Admin\Repositories\OperationLog;
use Illuminate\Routing\Controller;
use Illuminate\Support\Arr;

class LogController extends AdminController
{


    public function index(Content $content)
    {
        return $content
            ->title(trans('admin.operation_log'))
            ->description(trans('admin.list'))
            ->body($this->grid());
    }

    protected function grid()
    {
        return Grid::make(new AdminLog(), function (Grid $grid) {


////            $grid->column('id', 'ID')->sortable();
//            $grid->column('user', trans('admin.user'))
//                ->get('name')
//                ->link(function () {
//
//                    if ($this->user) {
//                        return admin_url('auth/users/' . $this->user['id']);
//                    }
//
//                })
//                ->responsive();




            $grid->column('user', trans('admin.user'))
                ->display(function () {
                    if (!empty($this->user) && !empty($this->user['name'])) {
                        return $this->user['name'];
                    }

                    if (!empty($this->related_user) && !empty($this->related_user['username'])) {
                        return $this->related_user['username'];
                    }

                    return $this->account ?: '-';
                })
                ->link(function () {




                    if (!empty($this->user)) {

                        return admin_url('auth/users/' . $this->user['id']);

                    }else{


                        return admin_url('users/'.$this->related_user['user_id'].'/edit');
                    }


                    return null;
                })
                ->responsive();


            $grid->column('com', '内容')->responsive()->display(function ($com) {
                $text = isset($com["text"]) ? $com["text"] : '';
                return "<pre class=\"dump\">{$com["form"]}\n{$text}</pre>";

            });


            $grid->column('created_at', trans('admin.created_at'))->responsive();

            $grid->model()
                ->with(['user', 'relatedUser'])
                ->where('user_id', '>', 0)
                ->orderBy('id', 'DESC');

            $grid->disableRowSelector();
            $grid->disableActions();
            $grid->disableCreateButton();
            $grid->disableQuickEditButton();
            $grid->disableEditButton();
            $grid->disableViewButton();
            $grid->setActionClass(Grid\Displayers\Actions::class);

            $grid->filter(function (Grid\Filter $filter) {
                $userModel = config('admin.database.users_model');

                $filter->in('user_id', trans('admin.user'))
                    ->multipleSelect($userModel::pluck('name', 'id'));

                $filter->between('created_at')->datetime();
            });

        });
    }

    public function destroy($id)
    {
        $ids = explode(',', $id);

        if (OperationLogModel::destroy(array_filter($ids))) {
            $data = [
                'status' => true,
                'message' => trans('admin.delete_succeeded'),
            ];
        } else {
            $data = [
                'status' => false,
                'message' => trans('admin.delete_failed'),
            ];
        }

        return response()->json($data);
    }
}
