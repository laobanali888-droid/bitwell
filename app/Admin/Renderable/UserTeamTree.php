<?php

namespace App\Admin\Renderable;

use App\Models\User;
use Dcat\Admin\Support\LazyRenderable;
use Dcat\Admin\Widgets\Tree;

class UserTeamTree extends LazyRenderable
{

    public function render()
    {
        $id = $this->key;


        return Tree::make(new User, function (Tree $tree) use ($id) {

            $tree->key('user_id');     // 主键字段
            $tree->parent('pid');      // 父级字段
            $tree->title('username');  // 显示文本字段
            // 让 root 节点可见：把 $rootId 自己也查出来（若需要）
            // $tree->model()->orWhere('user_id', $rootId);

            // 自定义节点展示
            $tree->branch(function ($node) {
                $name = $node['username'] ?? '-';
                return "ID:{$node['user_id']}　{$name}";
            });


        });
    }
}