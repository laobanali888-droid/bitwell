<?php
/*
 * @Descripttion:
 * @version:
 * @Author: GuaPi
 * @Date: 2021-07-29 10:40:49
 * @LastEditors: GuaPi
 * @LastEditTime: 2021-08-16 18:34:52
 */


namespace App\Admin\Renderable;


use App\Models\UserWallet;
use Dcat\Admin\Layout\Column;
use Dcat\Admin\Layout\Content;
use Dcat\Admin\Layout\Row;
use Dcat\Admin\Support\LazyRenderable;
use App\Admin\Metrics\User as UserCard;
use App\Models\User;
use Dcat\Admin\Widgets\Box;
use Dcat\Admin\Widgets\Card;
use Dcat\Admin\Widgets\Table;

class Parents extends LazyRenderable
{

    public function render()
    {

        $id = $this->user_id ?? $this->key;

        $parents = User::getParentUsers($id);

        // 生成自定义 HTML 表格，列宽由 JavaScript 动态同步
        $html = '<div class="table-responsive parents-expand-table"><table class="table table-bordered custom-data-table">';

        // 表头 - 完全对应主表格的20列，类名严格匹配
        $html .= '<thead><tr>';
        $html .= '<th class="column-__row-selector__"><input type="checkbox" class="grid-select-all" disabled style="pointer-events: none;"></th>'; // 第1列：复选框
        $html .= '<th class="column-user_id">Uid</th>';                  // 第2列：user_id
        $html .= '<th class="column-pid">上级ID</th>';                   // 第3列：pid（修正类名）
        $html .= '<th class="column-username">用户名</th>';               // 第4列：username
        $html .= '<th class="column-email">邮箱</th>';                    // 第5列：email
        $html .= '<th class="column-name">名称</th>';                     // 第6列：name
        $html .= '<th class="column-user_identity_text">身份</th>';       // 第7列：user_identity_text
        $html .= '<th class="column-上级">上级</th>';                      // 第8列：上级（展开列）
        $html .= '<th class="column-status">状态</th>';                   // 第9列：status
        $html .= '<th class="column-is_w">提现</th>';                     // 第10列：is_w
        $html .= '<th class="column-is_system">系统账户</th>';            // 第11列：is_system（修正类名）
        $html .= '<th class="column-total_balance">用户总余额</th>';       // 第12列：total_balance
        $html .= '<th class="column-bet_amount">下单总额</th>';            // 第13列：bet_amount
        $html .= '<th class="column-bet_charge">下单手续费</th>';          // 第14列：bet_charge
        $html .= '<th class="column-bet_profit">盈亏总额</th>';            // 第15列：bet_profit
        $html .= '<th class="column-total_recharge_all">充值总额</th>';    // 第16列：total_recharge_all
        $html .= '<th class="column-total_recharge_actual">实际充值总额</th>'; // 第17列：total_recharge_actual
        $html .= '<th class="column-total_withdraw_all">提款总额</th>';    // 第18列：total_withdraw_all
        $html .= '<th class="column-total_withdraw_actual">实际提款总额</th>'; // 第19列：total_withdraw_actual
        $html .= '<th class="column-__actions__">操作</th>';              // 第20列：__actions__
        $html .= '</tr></thead>';

        // 表体
        $html .= '<tbody>';
        foreach ($parents as $parent) {
            $html .= '<tr>';
            $html .= '<td class="column-__row-selector__"><input type="checkbox" class="grid-row-checkbox" disabled style="pointer-events: none;"></td>'; // 复选框
            $html .= '<td class="column-user_id">' . htmlspecialchars($parent->user_id ?? '') . '</td>';
            $html .= '<td class="column-pid">&nbsp;</td>';
            $html .= '<td class="column-username">' . htmlspecialchars($parent->username ?? '') . '</td>';
            $html .= '<td class="column-email">&nbsp;</td>';
            $html .= '<td class="column-name">&nbsp;</td>';
            $html .= '<td class="column-user_identity_text">' . htmlspecialchars($parent->user_identity_text ?? '') . '</td>';
            $html .= '<td class="column-上级">&nbsp;</td>';
            $html .= '<td class="column-status">&nbsp;</td>';
            $html .= '<td class="column-is_w">&nbsp;</td>';
            $html .= '<td class="column-is_system">&nbsp;</td>';
            $html .= '<td class="column-total_balance">&nbsp;</td>';
            $html .= '<td class="column-bet_amount">&nbsp;</td>';
            $html .= '<td class="column-bet_charge">&nbsp;</td>';
            $html .= '<td class="column-bet_profit">&nbsp;</td>';
            $html .= '<td class="column-total_recharge_all">&nbsp;</td>';
            $html .= '<td class="column-total_recharge_actual">&nbsp;</td>';
            $html .= '<td class="column-total_withdraw_all">&nbsp;</td>';
            $html .= '<td class="column-total_withdraw_actual">&nbsp;</td>';
            $html .= '<td class="column-__actions__">&nbsp;</td>';
            $html .= '</tr>';
        }
        $html .= '</tbody>';
        $html .= '</table></div>';

        return $html;
    }
}
