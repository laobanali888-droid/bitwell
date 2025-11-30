<?php

namespace App\Admin\Repositories;

use \App\Models\Admin\AdminLog as AdminLogModel;
use Dcat\Admin\Repositories\EloquentRepository;

class AdminLog extends EloquentRepository
{
    protected $eloquentClass = AdminLogModel::class;

}
