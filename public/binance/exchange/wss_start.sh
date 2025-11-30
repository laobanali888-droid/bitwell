
#!/bin/bash

# 进入脚本所在目录
cd "$(dirname "$0")"

# 创建 PID 目录（如不存在）
if [ ! -d "aaaruntime" ]; then
    mkdir -p aaaruntime
fi

# 保证有权限
chmod -R 777 aaaruntime

echo "正在关闭旧进程..."

# 停止所有 Workerman 进程
php depth.php stop
php trade.php stop
php market.php stop
php kline_1min.php stop
php kline_5min.php stop
php kline_15min.php stop
php kline_30min.php stop
php kline_60min.php stop
php kline_4hour.php stop
php kline_1day.php stop
php kline_1week.php stop
php kline_1mon.php stop

# 等待 1 秒 防止未完全退出
sleep 1

echo "正在后台启动全部 Workerman 服务..."

php depth.php start -d
php trade.php start -d
php market.php start -d
php kline_1min.php start -d
php kline_5min.php start -d
php kline_15min.php start -d
php kline_30min.php start -d
php kline_60min.php start -d
php kline_4hour.php start -d
php kline_1day.php start -d
php kline_1week.php start -d
php kline_1mon.php start -d

echo "全部启动成功！"

