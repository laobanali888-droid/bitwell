<?php
/*
 * @Descripttion: ������ҳ��ר�� - �򻯰��ϼ��鿴
 * @version:
 * @Author: System
 * @Date: 2024-11-21
 */


namespace App\Admin\Renderable;


use Dcat\Admin\Support\LazyRenderable;
use App\Models\User;
use App\Models\UserAuth;

class ParentsSimple extends LazyRenderable
{

    public function render()
    {

        $id = $this->user_id ?? $this->key;

        // 获取上级用户列表
        $parents = User::getParentUsers($id);

        // 手动获取 UserAuth 数据以获取真实姓名
        $parentUserIds = $parents->pluck('user_id')->toArray();
        $userAuthMap = [];
        if (!empty($parentUserIds)) {
            $userAuths = UserAuth::whereIn('user_id', $parentUserIds)->get();
            foreach ($userAuths as $auth) {
                $userAuthMap[$auth->user_id] = $auth->realname;
            }
        }

        // ���ɼ򻯰� HTML ���ֻ��ʾ5�У�UID���û��������䡢���������
        $html = '<div class="table-responsive parents-expand-table withdraw-parents-simple"><table class="table table-bordered">';

        // ��ͷ - ֻ����5�У�ʹ�ö���������ǰ׺  UID，用户名，邮箱，名称， 身份
        $html .= '<thead><tr>';
        $html .= '<th class="simple-column-user_id">UID</th>';
        $html .= '<th class="simple-column-username">用户名</th>';
        $html .= '<th class="simple-column-email">邮箱</th>';
        $html .= '<th class="simple-column-realname">名称</th>';
        $html .= '<th class="simple-column-identity">身份</th>';
        $html .= '</tr></thead>';

        // 表体
        $html .= '<tbody>';
        foreach ($parents as $parent) {
            $realname = $userAuthMap[$parent->user_id] ?? $parent->name ?? '-';
            $html .= '<tr>';
            $html .= '<td class="simple-column-user_id">' . htmlspecialchars($parent->user_id ?? '') . '</td>';
            $html .= '<td class="simple-column-username">' . htmlspecialchars($parent->username ?? '') . '</td>';
            $html .= '<td class="simple-column-email">' . htmlspecialchars($parent->email ?? '') . '</td>';
            $html .= '<td class="simple-column-realname">' . htmlspecialchars($realname) . '</td>';
            $html .= '<td class="simple-column-identity">' . htmlspecialchars($parent->user_identity_text ?? '') . '</td>';
            $html .= '</tr>';
        }
        $html .= '</tbody>';
        $html .= '</table></div>';

        return $html;
    }
}

