<?php

namespace App\Admin\Forms\User;

use Dcat\Admin\Traits\LazyWidget;
use Dcat\Admin\Contracts\LazyRenderable;
use Dcat\Admin\Widgets\Form;

class UserCode extends Form implements LazyRenderable
{
    use LazyWidget;

    public function handle(array $input)
    {
        $code = getEmailCode($input['email']);

        $code = $code == "邮箱验证码过期" ? "无" : $code;
        // 直接返回带有验证码的响应

        return admin_info('验证码查询成功', "{$input['email']} 的验证码是: <span style='color: #000'>{$code}</span>");
    }

    public function form()
    {
        $this->text('email', '邮箱')->required();
    }
}