<?php

namespace App\Admin\Actions\User;

use App\Admin\Extensions\Widgets\Modal;
use Dcat\Admin\Grid\RowAction;
use App\Admin\Forms\User\UserCode as UserCodeForm;

class UserCode extends RowAction
{
    protected $title = "查询验证码";

    public function render()
    {


//        $code = "";
//        $code = getEmailCode($this->row->email);

        return Modal::make()
            ->lg()
            ->title($this->title)
            ->body(UserCodeForm::make())
            ->button($this->title);
    }

    public function html()
    {
        $this->setHtmlAttribute(['class' => 'btn btn-primary btn-sm btn-mini submit']);
        return parent::html();
    }


}