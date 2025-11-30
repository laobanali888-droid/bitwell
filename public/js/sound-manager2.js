class OrderVoiceReminder {
    constructor(options = {}) {
        // 默认配置
        this.config = {
            volume: 0.7,
            // 音频文件映射表
            voiceMap: options.voiceMap || {
                'cz': '/sounds/cz.mp3',
                'tx': '/sounds/tx.mp3',
                'user': '/sounds/user.mp3'
            },
            ...options
        };

        // 状态变量
        this.isPlaying = false;
        this.isEnabled = true;
        // 存储所有音频元素
        this.audioElements = {};
        this.isInitialized = false;

        // 初始化音频
        this.initAudio();

        // 初始化通知系统
        this.initNotification();
    }

    // 初始化音频系统
    initAudio() {
        if (this.isInitialized) return;

        try {
            // 为每个音频类型创建音频元素
            for (const [soundType, path] of Object.entries(this.config.voiceMap)) {
                const audio = new Audio();
                audio.src = path;
                audio.preload = 'auto';
                audio.volume = this.config.volume;

                audio.addEventListener('canplaythrough', () => {
                    console.log(`音频 ${soundType} 加载成功`);
                });

                audio.addEventListener('ended', () => {
                    this.isPlaying = false;
                });

                audio.addEventListener('error', (e) => {
                    console.error(`音频 ${soundType} 加载失败:`, e);
                });

                this.audioElements[soundType] = audio;
            }

            this.isInitialized = true;
            console.log('订单语音提醒系统初始化成功');

        } catch (error) {
            console.error('音频系统初始化失败:', error);
        }
    }

    // 初始化通知系统
    initNotification() {
        // 创建通知容器
        this.notificationContainer = document.createElement('div');
        this.notificationContainer.id = 'order-notification-container';
        this.notificationContainer.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 10000;
            max-width: 300px;
        `;

        // 添加到页面
        if (document.body) {
            document.body.appendChild(this.notificationContainer);
        } else {
            document.addEventListener('DOMContentLoaded', () => {
                document.body.appendChild(this.notificationContainer);
            });
        }
    }

    // 播放订单提醒语音
    playOrderAlert(soundType = 'cz') {
        if (!this.isEnabled) {
            console.warn('语音提醒未启用');
            return;
        }

        const audio = this.audioElements[soundType];
        if (!audio) {
            console.warn(`未找到类型为 ${soundType} 的音频`);
            return;
        }

        try {
            // 如果正在播放，先停止
            if (this.isPlaying) {
                audio.pause();
                audio.currentTime = 0;
            }

            // 重置播放位置并设置音量
            audio.currentTime = 0;
            audio.volume = this.config.volume;

            // 播放音频
            const playPromise = audio.play();

            if (playPromise !== undefined) {
                playPromise.then(() => {
                    this.isPlaying = true;
                    console.log(`订单语音提醒已播放: ${soundType}`);
                }).catch(error => {
                    console.error('播放失败:', error);
                    this.isPlaying = false;
                });
            }
        } catch (error) {
            console.error('播放订单提醒时出错:', error);
            this.isPlaying = false;
        }
    }

    // 显示订单通知
    showNotification(orderData = {}, options = {}) {
        const {
            title = '您有新的订单！',
            message = '点击查看详情',
            duration = 5000,
            onClick = null,
            type = 'info', // 'info', 'success', 'warning', 'error'
            closable = true,
            autoClose = true
        } = options;

        // 创建通知元素
        const notification = document.createElement('div');
        notification.className = 'order-notification';
        notification.style.cssText = `
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            padding: 20px;
            margin-bottom: 10px;
            border-left: 4px solid ${this.getNotificationColor(type)};
            display: flex;
            align-items: flex-start;
            gap: 10px;
            cursor: ${onClick ? 'pointer' : 'default'};
            transform: translateX(150%);
            transition: transform 0.3s ease;
            max-width: 300px;
            position: relative;
        `;
        // 通知内容
        notification.innerHTML = `
            <div style="font-size: 20px; margin-top: 2px;">${this.getNotificationIcon(type)}</div>
            <div style="flex: 1;">
                <div style="font-weight: bold; font-size: 14px;">${title}</div>
                <div style="font-size: 12px; color: #666; margin-top: 5px;">${message}</div>
            </div>
            ${closable ? `<div class="notification-close" style="
                position: absolute;
                top: 8px;
                right: 0px;
                width: 16px;
                height: 16px;
                cursor: pointer;
                opacity: 0.6;
                font-size: 14px;
                line-height: 1;
            ">×</div>` : ''}
        `;

        // 添加到容器
        this.notificationContainer.appendChild(notification);

        // 显示动画
        setTimeout(() => {
            notification.style.transform = 'translateX(0)';
        }, 10);

        // 点击事件 - 点击通知主体
        if (onClick) {
            notification.addEventListener('click', (e) => {
                // 防止点击关闭按钮时触发
                if (!e.target.classList.contains('notification-close')) {
                    onClick(orderData);
                    if (autoClose) {
                        this.removeNotification(notification);
                    }
                }
            });
        }

        // 关闭按钮事件
        if (closable) {
            const closeBtn = notification.querySelector('.notification-close');
            closeBtn.addEventListener('click', (e) => {
                e.stopPropagation(); // 阻止事件冒泡
                this.removeNotification(notification);
            });

            // 鼠标悬停效果
            closeBtn.addEventListener('mouseenter', () => {
                closeBtn.style.opacity = '1';
            });
            closeBtn.addEventListener('mouseleave', () => {
                closeBtn.style.opacity = '0.6';
            });
        }


        return notification;
    }

    // 移除通知
    removeNotification(notification) {
        notification.style.transform = 'translateX(150%)';
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 300);
    }

    // 新增：移除所有通知
    removeAllNotifications() {
        const notifications = this.notificationContainer.querySelectorAll('.order-notification');

        notifications.forEach(notification => {
            this.removeNotification(notification);
        });

        console.log(`已移除 ${notifications.length} 个通知`);
    }

    // 获取通知颜色
    getNotificationColor(type) {
        const colors = {
            info: '#409EFF',
            success: '#67C23A',
            warning: '#E6A23C',
            error: '#F56C6C'
        };
        return colors[type] || colors.info;
    }

    // 获取通知图标
    getNotificationIcon(type) {
        const icons = {
            info: '🔔',
            success: '✅',
            warning: '⚠️',
            error: '❌'
        };
        return icons[type] || icons.info;
    }

    // 显示新订单通知
    showNewOrderNotification(orderData, onClick = null, options = {}) {
        const {
            closable = true,
            autoClose = true,
            duration = 5000
        } = options;

        const title = orderData.title || '您有新的订单！';
        const message = orderData.message || '点击查看详情';


        console.log(orderData)

        return this.showNotification(orderData, {
            title,
            message,
            type: 'success',
            onClick,
            closable,
            autoClose,
            duration
        });
    }

    // 启用/禁用语音提醒
    toggleReminder(enabled = null) {
        this.isEnabled = enabled !== null ? enabled : !this.isEnabled;
        console.log(`语音提醒${this.isEnabled ? '已启用' : '已禁用'}`);
        return this.isEnabled;
    }

    // 设置音量 (0-1)
    setVolume(volume) {
        this.config.volume = Math.max(0, Math.min(1, volume));
        // 设置所有音频元素的音量
        for (const audio of Object.values(this.audioElements)) {
            audio.volume = this.config.volume;
        }
        console.log(`音量已设置为: ${this.config.volume}`);
        return this.config.volume;
    }

    // 获取当前音量
    getVolume() {
        return this.config.volume;
    }

    // 获取系统状态
    getStatus() {
        return {
            isEnabled: this.isEnabled,
            isPlaying: this.isPlaying,
            volume: this.config.volume,
            voiceMap: this.config.voiceMap,
            isInitialized: this.isInitialized
        };
    }

    // 停止当前播放
    stop() {
        for (const audio of Object.values(this.audioElements)) {
            if (!audio.paused) {
                audio.pause();
                audio.currentTime = 0;
            }
        }
        this.isPlaying = false;
        console.log('语音提醒已停止');
    }

    // 销毁实例，释放资源
    destroy() {
        for (const audio of Object.values(this.audioElements)) {
            audio.pause();
            audio.src = '';
        }
        this.audioElements = {};

        // 移除通知容器
        if (this.notificationContainer && this.notificationContainer.parentNode) {
            this.notificationContainer.parentNode.removeChild(this.notificationContainer);
        }

        this.isInitialized = false;
        console.log('订单语音提醒系统已销毁');
    }
}

// 创建全局实例
if (typeof window !== 'undefined') {
    window.OrderVoiceReminder = OrderVoiceReminder;
}

// 导出模块
if (typeof module !== 'undefined' && module.exports) {
    module.exports = OrderVoiceReminder;
}
