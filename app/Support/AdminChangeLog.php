<?php

namespace App\Support;

use Dcat\Admin\Form;
use Illuminate\Support\Arr;
use App\Models\Admin\AdminLog;

class AdminChangeLog
{
    public static function fromForm(Form $form, $options = array())
    {
        // 读取快照（若未设置则兜底为空数组）

        $old = is_array($form->old) ? $form->old : array();
        $new = is_array($form->new) ? $form->new : array();

        // 配置
        $cfg = array_merge(array(
            'ignore' => config('change_log.ignore', array('_token', '_method', '_previous_', 'password_confirmation')),
            'sensitive' => config('change_log.sensitive', array('password', 'pwd', 'token', 'authorization')),
            'relations' => config('change_log.relations', array('roles' => 'id')), // 需要按ID数组比较的关系字段
            'labels' => config('change_log.labels', array()), // 字段中文名
            'enums' => config('change_log.enums', array()),  // 枚举翻译
            'op_labels' => array('create' => '新增', 'edit' => '更新', 'delete' => '删除', 'submit' => '提交'),
        ), $options);

        // 1) 忽略无关键
        foreach ($cfg['ignore'] as $ig) {
            if (array_key_exists($ig, $old)) unset($old[$ig]);
            if (array_key_exists($ig, $new)) unset($new[$ig]);
        }

        // 2) 关系字段统一成 ID 数组（处理 old/new）
        $normalizeIds = function ($val) {
            if (!is_array($val)) return $val;

            // 索引数组 + 子项数组：[['id'=>6,...], ['id'=>7,...]] 或包含 pivot
            $isAssoc = function ($a) {
                return is_array($a) && array_keys($a) !== range(0, count($a) - 1);
            };
            if (!empty($val) && is_array(reset($val))) {
                $ids = array();
                foreach ($val as $v) {
                    if (is_array($v)) {
                        if (isset($v['id'])) {
                            $ids[] = $v['id'];
                            continue;
                        }
                        // 常见 pivot 形态
                        if (isset($v['pivot'])) {
                            foreach ($v['pivot'] as $k => $vv) {
                                if (substr($k, -3) === '_id') {
                                    $ids[] = $vv;
                                    break;
                                }
                            }
                        }
                    } else {
                        $ids[] = $v;
                    }
                }
                // 过滤空
                $ids = array_values(array_filter($ids, function ($x) {
                    return $x !== null && $x !== '';
                }));
                return $ids;
            }

            // 关联数组：可能是 ['id'=>6,'name'=>'组长'] 或直接是键值对
            if ($isAssoc($val)) {
                if (isset($val['id'])) return array($val['id']);
                // 兜底：转值列表
                return array_values($val);
            }

            // 纯标量数组
            return array_values($val);
        };

        foreach ($cfg['relations'] as $field => $valueKey) {
            if (array_key_exists($field, $old)) $old[$field] = $normalizeIds($old[$field]);
            if (array_key_exists($field, $new)) $new[$field] = $normalizeIds($new[$field]);
        }

        // 3) 计算 diff_raw（未中文化）
        $keys = array_unique(array_merge(array_keys($old), array_keys($new)));
        $raw = array();

        $canon = function ($v) {
            if (is_bool($v)) return $v ? '1' : '0';
            if (is_array($v)) return json_encode(array_values($v), JSON_UNESCAPED_UNICODE);
            return (string)$v;
        };

        $lowerSensitive = array_map('strtolower', $cfg['sensitive']);

        foreach ($keys as $k) {
            $ov = array_key_exists($k, $old) ? $old[$k] : null;
            $nv = array_key_exists($k, $new) ? $new[$k] : null;

            // 敏感字段：只记录变化但脱敏
            if (in_array(strtolower($k), $lowerSensitive, true)) {
                if ($canon($ov) !== $canon($nv)) {
                    $raw[$k] = array('old' => '***', 'new' => '***');
                }
                continue;
            }

            if ($canon($ov) !== $canon($nv)) {
                $raw[$k] = array('old' => $ov, 'new' => $nv);
            }
        }

        // 4) 中文化（labels/enums）
        $diff = array();
        foreach ($raw as $k => $pair) {
            $label = isset($cfg['labels'][$k]) ? $cfg['labels'][$k] : $k;
            $map = isset($cfg['enums'][$k]) ? $cfg['enums'][$k] : null;

            $fmt = function ($v) use ($map) {
                if (is_array($v)) {
                    if (is_array($map)) {
                        $out = array();
                        foreach ($v as $id) {
                            $key = (string)$id;
                            $out[] = array_key_exists($key, $map) ? $map[$key] : $id;
                        }
                        return $out;
                    }
                    return $v;
                }
                if (is_array($map)) {
                    $key = (string)$v;
                    if (array_key_exists($key, $map)) return $map[$key];
                }
                return $v;
            };

            $diff[$label] = array('old' => $fmt($pair['old']), 'new' => $fmt($pair['new']));
        }

        // 5) 操作类型
        $op = $form->isCreating() ? 'create' : ($form->isEditing() ? 'edit' : 'submit');

        return array(
            'op' => $op,
            'diff' => $diff, // 中文化
            'raw' => $raw,  // 原始
        );
    }

    public static function saveFromForm(Form $form, $text = '')
    {
        $res = self::fromForm($form);

        $opCn = '提交';
        if ($res['op'] === 'create') $opCn = '新增';
        elseif ($res['op'] === 'edit') $opCn = '更新';
        elseif ($res['op'] === 'delete') $opCn = '删除';

        $payload = array(
            'form' => $opCn,
            'text' => $text ? $text : self::defaultText($form, $res['op']),
            'type' => 'form',
            'diff' => $res['diff'],
            'diff_raw' => $res['raw'],
        );
        dd($payload);

        AdminLog::addWithDiff($payload);
    }

    private static function defaultText(Form $form, $op)
    {
        $name = $form->username
            ? $form->username
            : ($form->model()->getAttribute('username')
                ? $form->model()->getAttribute('username')
                : ($form->model()->getAttribute('name') ? $form->model()->getAttribute('name') : '记录'));

        $opCn = '提交';
        if ($op === 'create') $opCn = '新增';
        elseif ($op === 'edit') $opCn = '更新';
        elseif ($op === 'delete') $opCn = '删除';

        return $opCn . ' ' . $name;
    }

}
