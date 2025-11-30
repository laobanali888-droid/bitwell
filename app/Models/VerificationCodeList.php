<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VerificationCodeList extends Model
{
    //用户意见反馈
    protected $primaryKey = 'id';

    protected $guarded = [];

    public $timestamps = false;
}
