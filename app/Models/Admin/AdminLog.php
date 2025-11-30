<?php

namespace App\Models\Admin;

use App\Models\User;
use Dcat\Admin\Admin;
use Dcat\Admin\Models\Administrator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminLog extends Model
{
    protected $table = 'admin_log';
    protected $primaryKey = 'id';
    protected $fillable = [
        'user_id',
        'com',
        'created_at',
    ];
    protected $casts = [
        'com' => 'array', // 核心配置：字段名 => 目标类型（array）
    ];

    public static function add($form, $text, $type = "string")
    {


        $com = [];
        if (is_string($form)) {
            $com["form"] = $form;
            $com["text"] = $text;
        } else {
            if ($form->isCreating()) {
                $com["form"] = "添加 {$text}";
            }

            if ($form->isEditing()) {
                $com["form"] = "编辑 {$text}";
            }

            if ($form->isDeleting()) {
                $com["form"] = "删除 {$text}";
            }

            $cfg = array_merge(array(
                'ignore' => config('change_log.ignore', array('_token', '_method', '_previous_', 'password_confirmation')),
                'sensitive' => config('change_log.sensitive', array('password', 'pwd', 'token', 'authorization')),
                'relations' => config('change_log.relations', array('roles' => 'id')), // 需要按ID数组比较的关系字段
                'labels' => config('change_log.labels', array()), // 字段中文名
                'enums' => config('change_log.enums', array()),  // 枚举翻译
                'op_labels' => array('create' => '新增', 'edit' => '更新', 'delete' => '删除', 'submit' => '提交'),
            ));
            $labels = $cfg["labels"][$form->logName];
            $com["text"] = static::diff($form->old, $form->new, $labels);
        }


        $com["type"] = $type;
        if ($com) {
            $data = [
                'com' => $com,
                'user_id' => Admin::user()->id,
            ];
            static::create($data);
        }

    }

    protected static function diff($old, $new, $labels)
    {

        $text = "";
        $roles = static::roles();
        $permissions = static::permissions();
        $getusernamearr = ['pid', 'referrer'];

        foreach ($new as $k => $v) {

            if (isset($old[$k])) {
                $name = $labels[$k] ?? $v;

                if (in_array($k, $getusernamearr) && $old[$k] != $v) {
                    $userList = User::query()->whereIn("user_id", [$v, $old[$k]])->pluck('username', 'user_id')->toArray();

                    $text .= "$name:{$userList[$old[$k]]}->{$userList[$v]}\n";
                } else {
                    if (is_string($old[$k]) && $old[$k] != $v) {
                        $text .= "$name:{$old[$k]}->{$v}\n";
                    }

                    if (is_array($old[$k])) {
                        if ($k == "roles" || $k == "permissions") {


                            $textMap = $k == "roles" ? $roles : $permissions;

                            $arr = diffArrayChanges($old[$k], $v);
                            if (count($arr["added"]) || count($arr["removed"])) {
                                $text .= "$name:\n";
                            }

                            if (count($arr["added"])) {
                                $arr_text = [];
                                foreach ($arr["added"] as $vl) {
                                    $arr_text[] = $textMap[$vl] ?? $v;
                                }
                                $text .= "增加权限" . implode("-", $arr_text);
                                $text .= "\n";

                            }
                            if (count($arr["removed"])) {
                                $arr_text = [];
                                foreach ($arr["removed"] as $vl) {
                                    $arr_text[] = $textMap[$vl] ?? $v;
                                }
                                $text .= "删除权限" . implode("-", $arr_text);
                                $text .= "\n";

                            }


                        }


                    }

                    if (is_int($old[$k]) && $old[$k] != $v) {
                        if (is_array($name)) {
                            $text .= "{$name['text']}:{$name['enums'][$old[$k]]}->{$name['enums'][$v]}\n";
                        } else {
                            if ($old[$k] != $v) {
                                $text .= "$name:{$old[$k]}->{$v}\n";
                            }
                        }

                    }
                }

            }

        }


        return $text;
    }

    protected static function roles()
    {
        $roleModel = config('admin.database.roles_model');

        return $roleModel::all()->pluck('name', 'id')->toArray();
    }

    protected static function permissions()

    {
        $roleModel = config('admin.database.permissions_model');

        return $roleModel::all()->pluck('name', 'id')->toArray();
    }

    public static function getUserName($userId)
    {
        $user = User::find($userId);
        $name = $user->account;
        if (blank($user->name)) {
            $name .= "[$user->name]";
        }
        if (blank($user->pid)) {
            $pname = User::find($user->pid);
            $name .= "|$pname->account";
            if (blank($pname->name)) {
                $name .= "[$pname->name]";
            }
        }

        return $name;

    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(Administrator::class);
    }

    public function relatedUser(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id', 'user_id');
    }
}

function diffArrayChanges(array $old, array $new)
{
    $arr = [];
    foreach ($old as $k => $v) {
        $arr[] = $v["id"];
    }


    // 去重并重新索引
    $old = array_values(array_unique($arr, SORT_REGULAR));
    $new = array_values(array_unique($new, SORT_REGULAR));

    // 增加：新数组有、旧数组没有
    $added = array_values(array_diff($new, $old));

    // 删除：旧数组有、新数组没有
    $removed = array_values(array_diff($old, $new));

    // 相同：两边都有
    $same = array_values(array_intersect($old, $new));

    return [
        'added' => $added,
        'removed' => $removed,
        'same' => $same,
    ];
}