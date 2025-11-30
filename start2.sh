#!/bin/bash

#切换到程序目录
cd /www/wwwroot/www.monacoxc.io
#!/bin/bash

# 函数定义：启动进程
start_process() {
    local PROJECT="$1"
    local COMMAND="$2"

    # 判断进程是否已存在
    PID=$(pgrep -f "$COMMAND")
    if [ -n "$PID" ]; then
        echo "[WARNING] $PROJECT is already started. (PID: $PID)"
        echo "[INFO] Killing existing $PROJECT process (PID: $PID)..."
        kill -9 $PID
        if [ $? -eq 0 ]; then
            echo "[INFO] Successfully killed $PROJECT (PID: $PID)."
        else
            echo "[ERROR] Failed to kill $PROJECT (PID: $PID)."
            return 1
        fi
    fi


    # 启动程序
    nohup $COMMAND >/dev/null 2>&1 &
    #nohup php artisan queue:listen --queue=cd2usdt >/dev/null 2>&1 &
    #nohup php artisan Order >/dev/null 2>&1 &

    # 获取新启动程序的 PID，并保存到文件
    PID=$!
    echo $PID > ~/$PROJECT.pid

    if [ $? -eq 0 ]; then
        echo "$PROJECT started. (PID: $PID)"
     else
        echo "[ERROR] Failed to start $PROJECT."
        return 1
    fi
}

# 启动 queue:listen 进程
start_process "ec2usdt" "php artisan queue:listen --queue=ec2usdt"
start_process "cd2usdt" "php artisan queue:listen --queue=cd2usdt"

start_process "RuZhang" "php artisan queue:listen --queue=RuZhang"
start_process "Second"  "php artisan queue:work --queue=Second --sleep=0 --tries=3 --timeout=60"

start_process "default_queue" "php artisan queue:listen --queue default"

# 启动其它自定义命令进程
#start_process "Order" "php artisan Order"

start_process "contractDealRobot" "php artisan contractDealRobot"

start_process "flatPosition" "php artisan flatPosition"

start_process "option" "php artisan option"

#start_process "SdealRobot" "php artisan SdealRobot"

#start_process "BdealRobot" "php artisan BdealRobot"

#start_process "AutoPool" "php artisan AutoPool"



# 启动 Redis 队列处理进程
start_process "UdunDeposit" "php artisan queue:work redis --queue=UdunDeposit"

start_process "handleContractEntrust" "php artisan queue:work redis --queue=handleContractEntrust"

start_process "handleEntrust" "php artisan queue:work redis --queue=handleEntrust"

start_process "HandleFlatPosition" "php artisan queue:work redis --queue=HandleFlatPosition"

start_process "triggerStrategy" "php artisan queue:work redis --queue=triggerStrategy"

start_process "delivery" "php artisan option:delivery"



cd /www/wwwroot/www.monacoxc.io/public/exchange
nohup sh wss_start.sh >/dev/null 2>&1 &


cd /www/wwwroot/www.monacoxc.io/public/swap
nohup sh swap_start.sh >/dev/null 2>&1 &


#cd /www/wwwroot/
#nohup ./w >/dev/null 2>&1 &
