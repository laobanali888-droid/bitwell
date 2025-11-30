<?php

namespace App\Admin\Controllers;

use App\Admin\Metrics\Examples;
use App\Admin\Metrics\Dashboard as Home;
use App\Http\Controllers\Controller;
use App\Models\RechargeManual;
use App\Models\UserAuth;
use App\Models\Withdraw;
use Dcat\Admin\Admin;
use Dcat\Admin\Controllers\Dashboard;
use Dcat\Admin\Layout\Column;
use Dcat\Admin\Layout\Content;
use Dcat\Admin\Layout\Row;

class HomeController extends Controller
{
    public static $css = [
        '/static/css/home.css',
    ];

    public function index(Content $content)
    {
        Admin::css(static::$css);

        return $content
            ->header('Dashboard')
            ->description('Description...')
            ->body(function (Row $row) {
                $row->column(6, function (Column $column) {
                    $column->row(new Home\TotalUsers());
                    $column->row(new Home\Tickets());
                });

                $row->column(6, function (Column $column) {
                    $column->row(new Home\Option());
                    $column->row(new Home\Exchange());
                    // $column->row(new Home\ProductOrders());
                });
            });
    }


    public function getOrder()
    {
        $w = Withdraw::query()
            ->where("status", 0)
            ->count();
        $c = RechargeManual::query()
            ->where("status", 0)
            ->count();
        $s = UserAuth::query()
            ->where("status", 1)
            ->count();
        $data = [
            "w" => $w ?? 0,
            "c" => $c ?? 0,
            "s" => $s ?? 0,

        ];
        $md5 = md5(json_encode($data));
        return response()->json([
            "w" => $w ?? 1,
            "c" => $c ?? 1,
            "s" => $s ?? 1,
            "md5" => $md5,
        ]);

//        return response()->json([
//            "w" => 1,
//            "c" => 1,
//            "s" => 1,
//            "md5" => $md5,
//        ]);
    }
}
