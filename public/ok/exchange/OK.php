<?php


use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;

class exchangeOK
{
    public $period;
    public $symbol;
    public $is_k;

    public function __construct($period, $symbol, $is_k = true)
    {
        $this->period = $period;
        $this->symbol = $symbol;
        $this->is_k = $is_k;

        if ($this->is_k) {
            foreach ($this->periods as $k => $v) {
                $this->getHistory($k);
            }
        }

    }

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

    public function getHistory($period, $cache_data = [], $before = "")
    {

        $http = new Workerman\Http\Client();
        $params = [
            'instId' => strtoupper($this->symbol) . '-USDT',
            'bar' => $period,
            'limit' => 300
        ];




        if ($before) {
            $params['after'] = $before;
        }
        $params = http_build_query($params);
        $http_url = 'https://www.okx.com/api/v5/market/history-candles?' . $params;
        echo $http_url . "\r\n";
        $t = $this;
        $http->get($http_url, function ($response) use ($period, $cache_data,$before, $t) {


            $status = $response->getStatusCode();

            file_put_contents($period.'-status-2222.log',$status);

            // ----------------- 429 处理：暂停一段时间后重试 -----------------
            if ($status == 429) {
                echo "[警告][$period] 429 Too Many Requests，暂停 2 秒后重试...\n";

                file_put_contents($period.'-429-111111.log',time());

                sleep(2);
                $t->getHistory($period, $cache_data, $before);
                return;
            }


            if ($status == 200) {
                $data = json_decode($response->getBody(), true);

                $kline_book_key = 'market:' . $this->symbol . '_kline_book_' . $this->periods[$period]['period'];

                if (is_array($data)) {

                    $cache_data2 = collect($data["data"], true)->map(function ($v) {
                        return [
                            'id' => intval($v['0'] / 1000), //时间戳
                            'open' => floatval($v['1']), //开盘价
                            'close' => floatval($v['4']),    //收盘价
                            'high' => floatval($v['2']), //最高价
                            'low' => floatval($v['3']),  //最低价
                            'amount' => floatval($v['5']),    //成交量(币)
                            'vol' => floatval($v['7']),  //成交额
                            'time' => intval($v['0'] / 1000),
                        ];
                    })->reject(function ($v) {
                        if ($v['id'] > time()) return true;
                    })->toArray();


                    $cache_data = array_merge($cache_data, $cache_data2);


                    $before = $cache_data[count($cache_data) - 1]['id'] . "000";

                    echo "$kline_book_key  数量" . count($cache_data) . "\r\n";
                    if (count($cache_data) < 1) {
                        usleep(500000); // 500ms
                        $t->getHistory($period, $cache_data, $before);
                    } else {

                        usort($cache_data, function ($a, $b) {
                            return $a['time'] <=> $b['time'];
                        });
                        $cache_data = $this->removeDuplicates($cache_data);
                        echo "去除重复$kline_book_key  数量" . count($cache_data) . "\r\n";
                        Cache::store('redis')->put($kline_book_key, $cache_data);
                    }
                }
            }


        }, function ($exception) {
            info($exception);
        });
    }

    private function removeDuplicates($data)
    {
        $seen = [];
        return array_filter($data, function ($item) use (&$seen) {
            if (in_array($item['id'], $seen)) {
                echo "移除重复时间戳: " . $item['id'] . "\r\n";
                return false;
            }
            $seen[] = $item['id'];
            return true;
        });
    }

    public function onConnectParams($channel = null)
    {
        $params = [];
        if ($this->is_k) {
            if ($channel) {
                $this->getHistory($this->period);
                $params[0] = [
                    "channel" => "candle" . $this->period,
                    "instId" => $this->symbol . '-USDT',
                ];
            } else {
                foreach ($this->periods as $key => $period) {
                    $params[] = [
                        "channel" => "candle" . $key,
                        "instId" => $this->symbol . '-USDT',
                    ];
                }
            }

        } else {
            $params[0] = [
                "channel" => $this->period,
                "instId" => $this->symbol . '-USDT',
            ];
        }

        $request = [
            "op" => "subscribe",
            "args" => $params,
        ];
        return json_encode($request);
    }

    public function data($data): array
    {
        $res = [];
        if (isset($data['data'])) {
            $stream = $data['arg'];
            $symbol = explode("-", $stream["instId"])[0]; //币种名称
            $period = str_after($stream['channel'], 'candle');

            $seconds = $this->periods[$period]['seconds'];
            $period = $this->periods[$period]['period'];
            if ($this->is_k) {
                $v = $data['data'][0];

                $cache_data = [
                    'id' => intval($v['0'] / 1000), //时间戳
                    'open' => floatval($v['1']), //开盘价
                    'close' => floatval($v['4']),    //收盘价
                    'high' => floatval($v['2']), //最高价
                    'low' => floatval($v['3']),  //最低价
                    'amount' => floatval($v['5']),    //成交量(币)
                    'vol' => floatval($v['7']),  //成交额
                    'time' => time(),
                ];

                if ($cache_data['id'] <= time() + 1) {
                    $kline_book_key = 'market:' . $symbol . '_kline_book_' . $period;
                    $kline_book = Cache::store('redis')->get($kline_book_key);

                    // 获取风控任务
                    $risk_key = 'fkJson:' . $symbol . '/USDT';
                    $risk = json_decode(Redis::get($risk_key), true);
                    $minUnit = $risk['minUnit'] ?? 0;
                    $count = $risk['count'] ?? 0;
                    $enabled = $risk['enabled'] ?? 0;
                    if (!blank($risk) && $enabled == 1) {
                        // 修改价格
                        $change = $minUnit * $count;
                        $cache_data['close'] = PriceCalculate($cache_data['close'], '+', $change, 8);
                        $cache_data['open'] = PriceCalculate($cache_data['open'], '+', $change, 8);
                        $cache_data['high'] = PriceCalculate($cache_data['high'], '+', $change, 8);
                        $cache_data['low'] = PriceCalculate($cache_data['low'], '+', $change, 8);
                    }

                    if ($period == '1min') {
                        // 1分钟基线
                        if (!blank($kline_book)) { //矫正K先开盘价
                            $prev_id = $cache_data['id'] - $seconds;
                            $prev_item = array_last($kline_book, function ($value, $key) use ($prev_id) {
                                return $value['id'] == $prev_id;
                            });

                            $cache_data['open'] = $prev_item['close'] ?? $cache_data['open'];
                        }

                        if (blank($kline_book)) {
                            Cache::store('redis')->put($kline_book_key, [$cache_data]);
                        } else {
                            $last_item1 = array_pop($kline_book); //弹出数据最后一个值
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
                        // 其他长周期K线都以前一周期作为参考 比如5minK线以1min为基础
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
                        $kline_base_book = Cache::store('redis')->get('market:' . $symbol . '_kline_book_' . $map['period']);
                        if (!blank($kline_base_book)) {
                            // 以5min周期为例 这里一次性取出1min周期前后10个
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
                                    // 有新的周期K线生成 此时尝试更新$last_item1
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

                    Cache::store('redis')->put('market:' . $symbol . '_kline_' . $period, $cache_data);

                    $res = [
                        "period" => $period,
                        "data" => $cache_data
                    ];
                }
            }

        } else {

        }

        return $res;
    }
}
