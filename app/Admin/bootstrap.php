<?php
/*
 * @Descripttion: 
 * @version: 
 * @Author: GuaPi
 * @Date: 2021-07-29 10:40:49
 * @LastEditors: GuaPi
 * @LastEditTime: 2021-07-31 23:19:38
 */

use Dcat\Admin\Admin;
use Dcat\Admin\Grid;
use Dcat\Admin\Form;
use Dcat\Admin\Grid\Filter;
use Dcat\Admin\Models\Menu;
use Dcat\Admin\Show;
use Dcat\Admin\Support\Helper;

/**
 * Dcat-admin - admin builder based on Laravel.
 * @author jqh <https://github.com/jqhph>
 *
 * Bootstraper for Admin.
 *
 * Here you can remove builtin form field:
 *
 * extend custom field:
 * Dcat\Admin\Form::extend('php', PHPEditor::class);
 * Dcat\Admin\Grid\Column::extend('php', PHPEditor::class);
 * Dcat\Admin\Grid\Filter::extend('php', PHPEditor::class);
 *
 * Or require js and css assets:
 * Admin::css('/packages/prettydocs/css/styles.css');
 * Admin::js('/packages/prettydocs/js/main.js');
 *
 */

// 注册声音管理器
Admin::js(asset('js/sound-manager2.js?v7'));
$url = admin_url('/order');
// 添加全局交互检测
Admin::script(<<<JS
if (!window.reminder){
    window.reminder = new OrderVoiceReminder({
   voiceMap: {
        'cz': '/sounds/cz.mp3',
        'tx': '/sounds/tx.mp3',
        'user': '/sounds/user.mp3'
    },
    volume: 0.8, // 音量 (0-1)
    autoPlay: true // 是否自动播放
});
}

if (!window.times){
window.times = null    
}

window.addEventListener('beforeunload', function() {
console.log('beforeunload');
    // localStorage.removeItem('order');
});

let md5 = sessionStorage.getItem("order");
console.log(md5);
// 获取新订单函数
async function fetchNewOrders() {
    try {
        const response = await fetch("{$url}");
        const result = await response.json();
        if(md5!=result.md5){
            md5 = result.md5
            sessionStorage.setItem("order",result.md5);
           handleNewOrder(result);
           
        }

  
    } catch (error) {
        console.error('获取新订单失败:', error);
    }
}

function openAdminTab(url, title, icon = 'fa fa-file-text', pageId = null) {
    const targetId = pageId || url.replace(/\W/g, '_');
    const opener = (window.top && window.top !== window && typeof window.top.openTab === 'function')
        ? window.top
        : (typeof window.openTab === 'function' ? window : null);

    if (opener && typeof opener.openTab === 'function') {
        opener.openTab(url, title, icon, targetId, true, 'absolute');
        return;
    }

    window.location.href = url;
}

// 处理新订单
function handleNewOrder(orderData) {
    window.reminder.removeAllNotifications();
    let pathname = window.location.pathname
    
    if(orderData.w && pathname!='/admin/withdraw'){
       
             
        window.reminder.showNewOrderNotification({
            title:"提币订单",
            message:"订单数量:"+orderData.w,
        }, (order) => {
        // 点击通知跳转到订单详情页
            openAdminTab('/admin/withdraw', '提币订单', 'fa fa-paper-plane', 'admin_withdraw');
        });
         window.reminder.playOrderAlert('tx')
         setTimeout(function() {
           window.reminder.playOrderAlert('tx')
         }, 5000)
    }
         
    if(orderData.c && pathname!='/admin/rechargeManual'){
        window.reminder.showNewOrderNotification({
            title:"充值订单",
            message:"订单数量:"+orderData.c,
        }, () => {
        // 点击通知跳转到订单详情页
            openAdminTab('/admin/rechargeManual', '充值订单', 'fa fa-credit-card', 'admin_recharge_manual');
        });
         window.reminder.playOrderAlert('cz')
          setTimeout(function() {
           window.reminder.playOrderAlert('cz')
         }, 5000)
    }

    if(orderData.s && pathname!='/admin/user-auth'){
       
 
        window.reminder.showNewOrderNotification( {
            title:"实名认证",
            message:"订单数量:"+orderData.s,
        }, (order) => {
        // 点击通知跳转到订单详情页
            openAdminTab('/admin/user-auth', '实名认证', 'fa fa-id-card', 'admin_user_auth');
        });
         window.reminder.playOrderAlert('user')
         setTimeout(function() {
           window.reminder.playOrderAlert('user')
         }, 5000)
    }
}
if (!window.times){
    window.times = setInterval(fetchNewOrders, 10000);
    console.log(window.times);
}



// 页面卸载时清理
window.addEventListener('beforeunload', function() {
    console.log('页面卸载，清理状态');
    // 清除 sessionStorage，确保下次加载是全新的状态
    sessionStorage.removeItem('order');
});

Dcat.ready(function () {
   console.log('页面加载完成，开始订单监控');
    // 立即检查一次
    fetchNewOrders();
});

JS
);


admin_inject_section(\AdminSection::LEFT_SIDEBAR_MENU, function () {
    $menuModel = config('admin.database.menu_model'); // 这里会拿到你配置的模型
    $builder = Dcat\Admin\Admin::menu();            // 菜单构造器（用于生成链接等）

    // 自己的查询语句
    $query = (new $menuModel)->newQuery()
        ->where('status', 1)
        ->orderBy('parent_id')
        ->orderBy('order');

    $user_roles = Admin::user()->roles->toArray()[0];

    if ($user_roles['slug'] == "administrator") {
        $nodes = $query->get()->toArray();
    } else {
        $nodes = (new $menuModel)->allNodes();
    }


    // 构成树（Helper::buildNestedArray 要求一维扁平数组）
    $tree = Helper::buildNestedArray($nodes);

    // 循环系统默认的菜单视图渲染
    $html = '';
    foreach ($tree as $item) {
        $html .= view('admin::partials.menu', [
            'item' => $item,
            'builder' => $builder,
        ])->render();
    }
    return $html;
});
config(['app.locale' => config('admin.lang') ?: config('app.locale')]);

Grid::resolving(function (Grid $grid) {
    $grid->filter(function (Filter $filter) {
        $filter->panel();
        $filter->expand();
    });

    //    $grid->withBorder();
    $grid->tableCollapse(false);
});

// Grid::extend('calc', function ($value, $symbol, $number, $deciaml = 2) {
//     switch ($symbol) {
//         case '+':
//             return ($value + $number);
//         case '-';
//             return ($value - $number);
//         case '*':
//             return ($value * $number);
//         case '/':
//             return bcdiv($value, $number, $deciaml);
//     };
// });

Admin::css('static/css/nxcrm.css');
