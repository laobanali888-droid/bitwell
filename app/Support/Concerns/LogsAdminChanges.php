<?php

namespace App\Support\Concerns;

use Dcat\Admin\Form;
use App\Support\AdminChangeLog;

trait LogsAdminChanges
{
    protected function attachChangeLogger(Form $form, $textBuilder = null)
    {
        return $form->saving(function (Form $form) use ($textBuilder) {
            $text = '';
            if (is_callable($textBuilder)) {
                $text = call_user_func($textBuilder, $form);
            }
            AdminChangeLog::saveFromForm($form, $text);
        });
    }
}
