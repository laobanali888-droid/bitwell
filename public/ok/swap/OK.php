<?php
//use Illuminate\Support\Facades\Cache;
//use Illuminate\Support\Facades\Redis;
//class OK
//{
//    public $period;
//    public $symbol;
//    public $is_k;
//    public function __construct($period, $symbol, $is_k=true){
//        $this->period = $period;
//        $this->symbol = $symbol;
//        $this->is_k = $is_k;
//
//        if($this->is_k){
//            foreach($this->periods as $k=>$v){
//                $this->getHistory($k);
//            }
//        }
//
//    }
//    public  $periods = [
//        '1m' => ['period' => '1min', 'seconds' => 60],
//        '5m' => ['period' => '5min', 'seconds' => 300],
//        '15m' => ['period' => '15min', 'seconds' => 900],
//        '30m' => ['period' => '30min', 'seconds' => 1800],
//        '1H' => ['period' => '60min', 'seconds' => 3600],
//        '4H' => ['period' => '4hour', 'seconds' => 14400],
//        '1D' => ['period' => '1day', 'seconds' => 86400],
//        '1W' => ['period' => '1week', 'seconds' => 604800],
//        '1M' => ['period' => '1mon', 'seconds' => 2592000],
//    ];
//
//    public function getHistory($period,$cache_data = [],$before="")
//    {
//
//        $http = new Workerman\Http\Client();
//        $params = [
//            'instId' => strtoupper($this->symbol).'-USDT-SWAP',
//            'bar' => $period,  // Bug 4 修复：使用正确的参数名 'bar' 替代 'interval'
//            'limit' => 300
//        ];
//
//        if ($before){
//            $params['after'] = $before;
//        }
//        $params = http_build_query($params);
//        $http_url = 'https://www.okx.com/api/v5/market/candles?' . $params;  // Bug 4 修复：使用正确的端点 'candles'
//        echo $http_url."\r\n";
//        $t = $this;
//        $http->get($http_url, function ($response) use ($period, $cache_data,$t) {
//            if ($response->getStatusCode() == 200) {
//                $data = json_decode($response->getBody(), true);
//
//                $kline_book_key = 'swap:' . $this->symbol . '_kline_book_' . $this->periods[$period]['period'];
//
//                if (is_array($data)) {
//
//                    $cache_data2 = collect($data["data"], true)->map(function ($v) {
//                        return [
//                            'id' => intval($v['0'] / 1000), //时间戳
//                            'open' => floatval($v['1']), //开盘价
//                            'close' => floatval($v['4']),    //收盘价
//                            'high' => floatval($v['2']), //最高价
//                            'low' => floatval($v['3']),  //最低价
//                            'amount' => floatval($v['5']),    //成交量(币)
//                            'vol' => floatval($v['7']),  //成交额
//                            'time' => intval($v['0'] / 1000),
//                        ];
//                    })->reject(function ($v) {
//                        if ($v['id'] > time()) return true;
//                    })->toArray();
//
//
//
//                    $cache_data = array_merge($cache_data,$cache_data2);
//
//
//
//
//                    $before = $cache_data[count($cache_data)-1]['id']."000";
//
//                    echo "$kline_book_key  数量".count($cache_data)."\r\n";
//                    // Bug 1 修复：判断是否有新数据，且不再固定要求1000条
//                    if(count($cache_data) < 1000 && count($cache_data2) > 0){
//                        usleep(500000); // 500ms
//                        $t->getHistory($period,$cache_data,$before);
//                    }else{
//                        // 无论多少条，都存入Redis（只要有数据）
//                        if(count($cache_data) > 0){
//                            usort($cache_data, function ($a, $b) {
//                                return $a['time'] <=> $b['time'];
//                            });
//                            $cache_data = $this->removeDuplicates($cache_data);
//                            echo "最终存储$kline_book_key  数量".count($cache_data)."\r\n";
//                            Cache::store('redis')->put($kline_book_key, $cache_data);
//                        }
//                    }
//                }
//            }
//
//
//        }, function ($exception) {
//            info($exception);
//        });
//    }
//
//    private function removeDuplicates($data) {
//        $seen = [];
//        return array_filter($data, function($item) use (&$seen) {
//            if (in_array($item['id'], $seen)) {
//                echo "移除重复时间戳: " . $item['id'] . "\r\n";
//                return false;
//            }
//            $seen[] = $item['id'];
//            return true;
//        });
//    }
//    public function onConnectParams($channel =null)
//    {
//        $params = [];
//        if ($this->is_k) {
//            if($channel){
//                $this->getHistory($this->period);
//                $params[0] = [
//                    "channel"=>"candle".$this->period,
//                    "instId"=>$this->symbol.'-USDT-SWAP',
//                ];
//            }else{
//                foreach ($this->periods as $key => $period) {
//                    $params[] = [
//                        "channel"=>"candle".$key,
//                        "instId"=>$this->symbol.'-USDT-SWAP',
//                    ];
//                }
//            }
//
//        }else{
//            $params[0] = [
//                "channel"=>$this->period,
//                "instId"=>$this->symbol.'-USDT-SWAP',
//            ];
//        }
//
//        $request = [
//            "op" => "subscribe",
//            "args" => $params,
//        ];
//        return json_encode($request);
//    }
//
//    public function data($data): array
//    {
//        $res = [];
//        if (isset($data['data'])) {
//            $stream = $data['arg'];
//            $symbol = explode("-",$stream["instId"])[0]; //币种名称
//            $period = str_after($stream['channel'], 'candle');
//
//            $seconds = $this->periods[$period]['seconds'];
//            $period = $this->periods[$period]['period'];
//            if ($this->is_k){
//                $v= $data['data'][0];
//
//                $cache_data = [
//                    'id' => intval($v['0'] / 1000), //时间戳
//                    'open' => floatval($v['1']), //开盘价
//                    'close' => floatval($v['4']),    //收盘价
//                    'high' => floatval($v['2']), //最高价
//                    'low' => floatval($v['3']),  //最低价
//                    'amount' => floatval($v['5']),    //成交量(币)
//                    'vol' => floatval($v['7']),  //成交额
//                    'time' => time(),
//                ];
//
//                if ($cache_data['id']  <= time() + 1) {
//                    $kline_book_key = 'swap:' . $symbol . '_kline_book_' . $period;
//                    $kline_book = Cache::store('redis')->get($kline_book_key);
//
//                    // 获取风控任务
//                    $risk_key = 'fkJson:' . $symbol . '/USDT';
//                    $risk = json_decode(Redis::get($risk_key), true);
//                    $minUnit = $risk['minUnit'] ?? 0;
//                    $count = $risk['count'] ?? 0;
//                    $enabled = $risk['enabled'] ?? 0;
//                    if (!blank($risk) && $enabled == 1) {
//                        // 修改价格
//                        $change = $minUnit * $count;
//                        $cache_data['close']    = PriceCalculate($cache_data['close'], '+', $change, 8);
//                        $cache_data['open']     = PriceCalculate($cache_data['open'], '+', $change, 8);
//                        $cache_data['high']     = PriceCalculate($cache_data['high'], '+', $change, 8);
//                        $cache_data['low']      = PriceCalculate($cache_data['low'], '+', $change, 8);
//                    }
//
//                    if ($period == '1min') {
//                        // 1分钟基线
//                        if (!blank($kline_book)) { //矫正K先开盘价
//                            $prev_id = $cache_data['id'] - $seconds;
//                            $prev_item = array_last($kline_book, function ($value, $key) use ($prev_id) {
//                                return $value['id'] == $prev_id;
//                            });
//
//                            $cache_data['open'] = $prev_item['close']??$cache_data['open'];
//                        }
//
//                        if (blank($kline_book)) {
//                            Cache::store('redis')->put($kline_book_key, [$cache_data]);
//                        } else {
//                            $last_item1 = array_pop($kline_book); //弹出数据最后一个值
//                            if ($last_item1['id'] == $cache_data['id']) {
//                                array_push($kline_book, $cache_data);
//                            } else {
//                                array_push($kline_book, $last_item1, $cache_data);
//                            }
//
//                            if (count($kline_book) > 3000) {
//                                array_shift($kline_book);
//                            }
//                            Cache::store('redis')->put($kline_book_key, $kline_book);
//                        }
//                    } else {
//                        // 其他长周期K线都以前一周期作为参考 比如5minK线以1min为基础
//                        $periodMap = [
//                            '5min' => ['period' => '1min', 'seconds' => 60],
//                            '15min' => ['period' => '5min', 'seconds' => 300],
//                            '30min' => ['period' => '15min', 'seconds' => 900],
//                            '60min' => ['period' => '30min', 'seconds' => 1800],
//                            '4hour' => ['period' => '60min', 'seconds' => 3600],
//                            '1day' => ['period' => '4hour', 'seconds' => 14400],
//                            '1week' => ['period' => '1week', 'seconds' => 86400],
//                            '1mon' => ['period' => '1mon', 'seconds' => 604800],
//                        ];
//                        $map = $periodMap[$period] ?? null;
//                        $kline_base_book = Cache::store('redis')->get('swap:' . $symbol . '_kline_book_' . $map['period']);
//                        if (!blank($kline_base_book)) {
//                            // 以5min周期为例 这里一次性取出1min周期前后10个
//                            $first_item_id = $cache_data['id'];
//                            $last_item_id = $cache_data['id'] + $seconds - $map['seconds'];
//                            $items1 = array_where($kline_base_book, function ($value, $key) use ($first_item_id, $last_item_id) {
//                                return $value['id'] >= $first_item_id && $value['id'] <= $last_item_id;
//                            });
//
//                            if (!blank($items1)) {
//                                $cache_data['open']     = array_first($items1)['open'] ?? $cache_data['open'];
//                                $cache_data['close']    = array_last($items1)['close'] ?? $cache_data['close'];
//                                $cache_data['high']     = max(array_pluck($items1, 'high')) ?? $cache_data['high'];
//                                $cache_data['low']      = min(array_pluck($items1, 'low')) ?? $cache_data['low'];
//                            }
//
//                            if (blank($kline_book)) {
//                                Cache::store('redis')->put($kline_book_key, [$cache_data]);
//                            } else {
//                                $last_item1 = array_pop($kline_book);
//                                if ($last_item1['id'] == $cache_data['id']) {
//                                    array_push($kline_book, $cache_data);
//                                } else {
//                                    $update_last_item1 = $last_item1;
//                                    // 有新的周期K线生成 此时尝试更新$last_item1
//                                    $first_item_id2 = $cache_data['id'] - $seconds;
//                                    $last_item_id2 = $cache_data['id'] - $map['seconds'];
//                                    $items2 = array_where($kline_base_book, function ($value, $key) use ($first_item_id2, $last_item_id2) {
//                                        return $value['id'] >= $first_item_id2 && $value['id'] <= $last_item_id2;
//                                    });
//                                    if (!blank($items2)) {
//                                        $update_last_item1['open']     = array_first($items2)['open'] ?? $update_last_item1['open'];
//                                        $update_last_item1['close']    = array_last($items2)['close'] ?? $update_last_item1['close'];
//                                        $update_last_item1['high']     = max(array_pluck($items2, 'high')) ?? $update_last_item1['high'];
//                                        $update_last_item1['low']      = min(array_pluck($items2, 'low')) ?? $update_last_item1['low'];
//                                    }
//                                    array_push($kline_book, $update_last_item1, $cache_data);
//                                }
//                                if (count($kline_book) > 3000) {
//                                    array_shift($kline_book);
//                                }
//                                Cache::store('redis')->put($kline_book_key, $kline_book);
//                            }
//                        }
//                    }
//
//                    Cache::store('redis')->put('swap:' . $symbol . '_kline_' . $period, $cache_data);
//
//                    $res = [
//                        "period"=>$period,
//                        "data"=>$cache_data
//                    ];
//                }
//            }
//
//        }else{
//
//        }
//
//        return $res;
//    }
//}





use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;

class OK
{
    public $period;
    public $symbol;
    public $is_k;

    // ----------------- 全局限流控制（所有 OK 实例共享） -----------------
    protected static $lastRequestAt = 0;     // 上次请求时间
    protected static $minInterval = 0.35;  // 每次请求最小间隔（秒），值越大越安全

    public function __construct($period, $symbol, $is_k = true)
    {
        $this->period = $period;   // 例如：'1D'
        $this->symbol = $symbol;   // 例如：'XAUT'
        $this->is_k = $is_k;

        foreach ($this->periods as $k => $v) {
            $this->getHistory($k);
        }

    }

    // 周期映射：键是 OKX 的 bar（1m/5m/1D/1W...），value 是你自己的标识
    public $periods = [
        '1m' => ['period' => '1min', 'seconds' => 60],
        '5m' => ['period' => '5min', 'seconds' => 300],
        '15m' => ['period' => '15min', 'seconds' => 900],
        '30m' => ['period' => '30min', 'seconds' => 1800],
        '1H' => ['period' => '60min', 'seconds' => 3600],
        '4H' => ['period' => '4hour', 'seconds' => 14400],
        '1D' => ['period' => '1day', 'seconds' => 86400],
        '1W' => ['period' => '1week', 'seconds' => 604800],
        '1M' => ['period' => '1mon', 'seconds' => 2592000],
    ];

    // 统一限流：确保单进程内 QPS 不会太高，避免 429
    protected function throttle()
    {
        $now = microtime(true);
        if (self::$lastRequestAt > 0) {
            $delta = $now - self::$lastRequestAt;
            if ($delta < self::$minInterval) {
                $sleepUs = (int)((self::$minInterval - $delta) * 1000000);
                if ($sleepUs > 0) {
                    usleep($sleepUs);
                }
            }
        }
        self::$lastRequestAt = microtime(true);
    }

    /**
     * 拉某个周期的历史 K 线
     *
     * @param string $period 比如 '1D' / '1m'（对应上面的 periods key）
     * @param array $cache_data 已经积累的历史数据（递归翻页时用）
     * @param string $before 分页用的毫秒时间戳字符串（翻更早的数据）
     */
    public function getHistory($period, $cache_data = [], $before = '')
    {
        // 每次请求前做限流
        $this->throttle();

        $http = new Workerman\Http\Client();

        $params = [
            'instId' => strtoupper($this->symbol) . '-USDT-SWAP',
            'bar' => $period,   // OKX bar：1m/5m/1D/1W...
            'limit' => 1500,
        ];

        // OKX 翻更早的数据用 before（毫秒时间戳）
        if ($before) {
            $params['before'] = $before;
        }

        $http_url = 'https://www.okx.com/api/v5/market/candles?' . http_build_query($params);

        echo "[请求][$period] $http_url\n";

        $t = $this;


        file_put_contents($period.'--url.log',$http_url);

        $http->get($http_url, function ($response) use ($period, $cache_data, $before, $t) {

            $status = $response->getStatusCode();

            file_put_contents($period.'111111.log',$status);


            // ----------------- 429 处理：暂停一段时间后重试 -----------------
            if ($status == 429) {
                echo "[警告][$period] 429 Too Many Requests，暂停 2 秒后重试...\n";

                file_put_contents($period.'-429-111111.log',time());

                sleep(2);
                $t->getHistory($period, $cache_data, $before);
                return;
            }

            if ($status != 200) {
                echo "[错误][$period] HTTP 状态码：{$status}\n";
                return;
            }

            $data = json_decode($response->getBody(), true);

            if (!is_array($data) || empty($data['data'])) {
                echo "[提示][$period] 返回数据为空，结束此周期拉取。\n";
                return;
            }

            $kline_book_key = 'swap:' . $t->symbol . '_kline_book_' . $t->periods[$period]['period'];

            // OKX 返回的数据是倒序的：[最新, 次新, ...]
            $cache_data2 = collect($data['data'], true)->map(function ($v) {
                return [
                    'id' => intval($v[0] / 1000), // 时间戳（秒）
                    'open' => floatval($v[1]),
                    'high' => floatval($v[2]),
                    'low' => floatval($v[3]),
                    'close' => floatval($v[4]),
                    'amount' => floatval($v[5]),      // 成交量
                    'vol' => floatval($v[7]),      // 成交额
                    'time' => intval($v[0] / 1000),
                ];
            })->reject(function ($v) {
                return $v['id'] > time(); // 把未来时间的 K 线过滤掉
            })->toArray();

            // 合并本次抓取的数据
            $cache_data = array_merge($cache_data, $cache_data2);

            echo "[进度][$period] {$kline_book_key} 当前累计：" . count($cache_data) . " 条\n";

            // ----------------- 翻页逻辑：等于 1500 说明还有更早的，继续翻 -----------------
            if (count($cache_data2) == 1500) {
                $beforeNext = $cache_data[count($cache_data) - 1]['id'] . '000'; // 记得补 3 位，变成毫秒
                // 再额外休息一下，进一步降低触发 429 的概率
                usleep(400000); // 0.4 秒
                $t->getHistory($period, $cache_data, $beforeNext);
                return;
            }

            // ----------------- 已经到底：排序 + 去重 + 落库 -----------------
            usort($cache_data, function ($a, $b) {
                return $a['time'] <=> $b['time'];
            });

            $cache_data = $t->removeDuplicates($cache_data);

            echo "[完成][$period] {$kline_book_key} 去重后总条数：" . count($cache_data) . "\n";

            Cache::store('redis')->put($kline_book_key, $cache_data);

        }, function ($exception) use ($period) {
            echo "[异常][$period] getHistory 调用失败：" . $exception->getMessage() . "\n";
        });
    }

    // 去重：按时间戳 id 去重
    private function removeDuplicates($data)
    {
        $seen = [];
        $result = [];

        foreach ($data as $item) {
            if (in_array($item['id'], $seen)) {
                echo "移除重复时间戳: {$item['id']}\n";
                continue;
            }
            $seen[] = $item['id'];
            $result[] = $item;
        }

        return $result;
    }

    // WebSocket 订阅参数
    public function onConnectParams($channel = null)
    {
        $params = [];
        if ($this->is_k) {
            if ($channel) {
                // 只订阅当前构造传进来的 $this->period
                $this->getHistory($this->period); // 只拉一个周期的历史
                $params[0] = [
                    "channel" => "candle" . $this->period,
                    "instId" => $this->symbol . '-USDT-SWAP',
                ];
            } else {
                // 订阅所有周期
                foreach ($this->periods as $key => $period) {
                    $params[] = [
                        "channel" => "candle" . $key,
                        "instId" => $this->symbol . '-USDT-SWAP',
                    ];
                }
            }
        } else {
            $params[0] = [
                "channel" => $this->period,
                "instId" => $this->symbol . '-USDT-SWAP',
            ];
        }

        $request = [
            "op" => "subscribe",
            "args" => $params,
        ];
        return json_encode($request);
    }

    // WebSocket 推送的数据处理（你原来的逻辑基本保持不动）
    public function data($data): array
    {
        $res = [];

        if (isset($data['data'])) {
            $stream = $data['arg'];
            $symbol = explode("-", $stream["instId"])[0]; // 币种名称，如 XAUT
            $periodKey = str_after($stream['channel'], 'candle'); // '1m' / '1D' ...

            $seconds = $this->periods[$periodKey]['seconds'];
            $period = $this->periods[$periodKey]['period']; // '1day' 等

            if ($this->is_k) {
                $v = $data['data'][0];

                $cache_data = [
                    'id' => intval($v[0] / 1000),
                    'open' => floatval($v[1]),
                    'high' => floatval($v[2]),
                    'low' => floatval($v[3]),
                    'close' => floatval($v[4]),
                    'amount' => floatval($v[5]),
                    'vol' => floatval($v[7]),
                    'time' => time(),
                ];

                if ($cache_data['id'] <= time() + 1) {

                    $kline_book_key = 'swap:' . $symbol . '_kline_book_' . $period;
                    $kline_book = Cache::store('redis')->get($kline_book_key);

                    // 风控调整价格
                    $risk_key = 'fkJson:' . $symbol . '/USDT';
                    $risk = json_decode(Redis::get($risk_key), true);
                    $minUnit = $risk['minUnit'] ?? 0;
                    $count = $risk['count'] ?? 0;
                    $enabled = $risk['enabled'] ?? 0;
                    if (!blank($risk) && $enabled == 1) {
                        $change = $minUnit * $count;
                        $cache_data['close'] = PriceCalculate($cache_data['close'], '+', $change, 8);
                        $cache_data['open'] = PriceCalculate($cache_data['open'], '+', $change, 8);
                        $cache_data['high'] = PriceCalculate($cache_data['high'], '+', $change, 8);
                        $cache_data['low'] = PriceCalculate($cache_data['low'], '+', $change, 8);
                    }

                    if ($period == '1min') {
                        if (!blank($kline_book)) {
                            $prev_id = $cache_data['id'] - $seconds;
                            $prev_item = array_last($kline_book, function ($value, $key) use ($prev_id) {
                                return $value['id'] == $prev_id;
                            });
                            $cache_data['open'] = $prev_item['close'] ?? $cache_data['open'];
                        }

                        if (blank($kline_book)) {
                            Cache::store('redis')->put($kline_book_key, [$cache_data]);
                        } else {
                            $last_item1 = array_pop($kline_book);
                            if ($last_item1['id'] == $cache_data['id']) {
                                array_push($kline_book, $cache_data);
                            } else {
                                array_push($kline_book, $last_item1, $cache_data);
                            }

                            if (count($kline_book) > 3000) {
                                array_shift($kline_book);
                            }
                            Cache::store('redis')->put($kline_book_key, $kline_book);
                        }
                    } else {
                        // 其它周期基于短周期聚合的逻辑（保持你原来的逻辑）
                        $periodMap = [
                            '5min' => ['period' => '1min', 'seconds' => 60],
                            '15min' => ['period' => '5min', 'seconds' => 300],
                            '30min' => ['period' => '15min', 'seconds' => 900],
                            '60min' => ['period' => '30min', 'seconds' => 1800],
                            '4hour' => ['period' => '60min', 'seconds' => 3600],
                            '1day' => ['period' => '4hour', 'seconds' => 14400],
                            '1week' => ['period' => '1week', 'seconds' => 86400],
                            '1mon' => ['period' => '1mon', 'seconds' => 604800],
                        ];
                        $map = $periodMap[$period] ?? null;
                        if ($map) {
                            $kline_base_book = Cache::store('redis')->get('swap:' . $symbol . '_kline_book_' . $map['period']);
                            if (!blank($kline_base_book)) {
                                $first_item_id = $cache_data['id'];
                                $last_item_id = $cache_data['id'] + $seconds - $map['seconds'];
                                $items1 = array_where($kline_base_book, function ($value, $key) use ($first_item_id, $last_item_id) {
                                    return $value['id'] >= $first_item_id && $value['id'] <= $last_item_id;
                                });

                                if (!blank($items1)) {
                                    $cache_data['open'] = array_first($items1)['open'] ?? $cache_data['open'];
                                    $cache_data['close'] = array_last($items1)['close'] ?? $cache_data['close'];
                                    $cache_data['high'] = max(array_pluck($items1, 'high')) ?? $cache_data['high'];
                                    $cache_data['low'] = min(array_pluck($items1, 'low')) ?? $cache_data['low'];
                                }

                                if (blank($kline_book)) {
                                    Cache::store('redis')->put($kline_book_key, [$cache_data]);
                                } else {
                                    $last_item1 = array_pop($kline_book);
                                    if ($last_item1['id'] == $cache_data['id']) {
                                        array_push($kline_book, $cache_data);
                                    } else {
                                        $update_last_item1 = $last_item1;
                                        $first_item_id2 = $cache_data['id'] - $seconds;
                                        $last_item_id2 = $cache_data['id'] - $map['seconds'];
                                        $items2 = array_where($kline_base_book, function ($value, $key) use ($first_item_id2, $last_item_id2) {
                                            return $value['id'] >= $first_item_id2 && $value['id'] <= $last_item_id2;
                                        });
                                        if (!blank($items2)) {
                                            $update_last_item1['open'] = array_first($items2)['open'] ?? $update_last_item1['open'];
                                            $update_last_item1['close'] = array_last($items2)['close'] ?? $update_last_item1['close'];
                                            $update_last_item1['high'] = max(array_pluck($items2, 'high')) ?? $update_last_item1['high'];
                                            $update_last_item1['low'] = min(array_pluck($items2, 'low')) ?? $update_last_item1['low'];
                                        }
                                        array_push($kline_book, $update_last_item1, $cache_data);
                                    }
                                    if (count($kline_book) > 3000) {
                                        array_shift($kline_book);
                                    }
                                    Cache::store('redis')->put($kline_book_key, $kline_book);
                                }
                            }
                        }
                    }

                    Cache::store('redis')->put('swap:' . $symbol . '_kline_' . $period, $cache_data);

                    $res = [
                        "period" => $period,
                        "data" => $cache_data,
                    ];
                }
            }

        }

        return $res;
    }
}

