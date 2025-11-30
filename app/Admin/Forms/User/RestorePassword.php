<?php

namespace App\Admin\Forms\User;

use App\Models\Admin\AdminLog;
use App\Models\AdminModifyPasswordLogs;
use App\Models\User;
use Dcat\Admin\Actions\Response;

use Dcat\Admin\Traits\HasPermissions;
use Dcat\Admin\Widgets\Form;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class RestorePassword extends Form
{
    /**
     * @return string
     */
    //    protected $title = '恢复密码';

    public function __construct($user_id = null)
    {
        $this->user_id = $user_id;

        parent::__construct();
    }

    /**
     * Handle the action request.
     *
     * @param Request $request
     *
     * @return Response
     */
    public function handle(array $input)
    {
        $user_id = $input['user_id'] ?? null;
        if (!$user_id) {
            return $this->error('参数错误');
        }
        $user = User::query()->find($user_id);
        if (!$user) return $this->error('记录不存在');
        $type = $input['type'] ?? null;
        if (empty($type)) {
            return $this->error("请选择类型");
        }
        $modifyPasswordLog = AdminModifyPasswordLogs::query()->where("type", $type)->latest()->first();
        if (blank($modifyPasswordLog)) return $this->error('没有修改过密码');

        $user->update([$type => $modifyPasswordLog['user_password_hash']]);
        $t = "";
        if ($type == 'password') {
            $t = "登录";
        } else {
            $t = "支付";
        }
        AdminLog::add("用户恢复{$t}密码", "{$user['username']}");
        return $this->success('Processed successfully.');
    }


    public function form()
    {


        $this->radio('type', '类型')->options(['password' => '登录密码', 'payword' => '支付密码']);
        $this->hidden('user_id')->value($this->user_id);
    }

    /**
     * @return string|array|void
     */
//    public function confirm()
//    {
//        return ['确定执行该操作?'];
//    }

    /**
     * @param Model|Authenticatable|HasPermissions|null $user
     *
     * @return bool
     */
    protected function authorize($user): bool
    {
        return true;
    }

    /**
     * @return array
     */
    protected function parameters()
    {
        return [];
    }
}
