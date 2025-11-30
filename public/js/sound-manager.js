class OrderVoiceReminder {
    constructor(options = {}) {
        // 默认配置
        this.config = {
            volume: 0.7,
            voicePath: options.voicePath || '/sounds/cz.mp3',
            ...options
        };

        // 状态变量
        this.isPlaying = false;
        this.isEnabled = true;
        this.audioElement = null;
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
            this.audioElement = new Audio();
            this.audioElement.src = this.config.voicePath;
            this.audioElement.preload = 'auto';
            this.audioElement.volume = this.config.volume;

            // 监听音频事件
            this.audioElement.addEventListener('canplaythrough', () => {
                console.log('订单语音提醒系统初始化成功');
                this.isInitialized = true;
            });

            this.audioElement.addEventListener('ended', () => {
                this.isPlaying = false;
            });

            this.audioElement.addEventListener('error', (e) => {
                console.error('音频加载失败:', e);
                this.isPlaying = false;
            });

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
    playOrderAlert() {
        if (!this.isEnabled || !this.audioElement) {
            console.warn('语音提醒未启用或音频未初始化');
            return;
        }

        try {
            // 如果正在播放，先停止
            if (this.isPlaying) {
                this.audioElement.pause();
                this.audioElement.currentTime = 0;
            }

            // 重置播放位置并设置音量
            this.audioElement.currentTime = 0;
            this.audioElement.volume = this.config.volume;

            // 播放音频
            const playPromise = this.audioElement.play();

            if (playPromise !== undefined) {
                playPromise.then(() => {
                    this.isPlaying = true;
                    console.log('订单语音提醒已播放');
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
            type = 'info' // 'info', 'success', 'warning', 'error'
        } = options;

        // 创建通知元素
        const notification = document.createElement('div');
        notification.className = 'order-notification';
        notification.style.cssText = `
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            padding: 15px;
            margin-bottom: 10px;
            border-left: 4px solid ${this.getNotificationColor(type)};
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            transform: translateX(150%);
            transition: transform 0.3s ease;
            max-width: 300px;
        `;

        // 通知内容
        notification.innerHTML = `
            <div style="font-size: 20px;">${this.getNotificationIcon(type)}</div>
            <div>
                <div style="font-weight: bold; font-size: 14px;">${title}</div>
                <div style="font-size: 12px; color: #666; margin-top: 5px;">${message}</div>
            </div>
        `;

        // 添加到容器
        this.notificationContainer.appendChild(notification);

        // 显示动画
        setTimeout(() => {
            notification.style.transform = 'translateX(0)';
        }, 10);

        // 点击事件
        if (onClick) {
            notification.addEventListener('click', () => {
                onClick(orderData);
                this.removeNotification(notification);
            });
        } else {
            notification.addEventListener('click', () => {
                this.removeNotification(notification);
            });
        }

        // 自动移除
        // setTimeout(() => {
        //     this.removeNotification(notification);
        // }, duration);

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
    showNewOrderNotification(orderData, onClick = null) {
        const title = orderData.title;
        const message = orderData.message;

        return this.showNotification(orderData, {
            title,
            message,
            type: 'success',
            onClick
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
        if (this.audioElement) {
            this.audioElement.volume = this.config.volume;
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
            voicePath: this.config.voicePath,
            isInitialized: this.isInitialized
        };
    }

    // 停止当前播放
    stop() {
        if (this.audioElement && !this.audioElement.paused) {
            this.audioElement.pause();
            this.audioElement.currentTime = 0;
            this.isPlaying = false;
            console.log('语音提醒已停止');
        }
    }

    // 销毁实例，释放资源
    destroy() {
        if (this.audioElement) {
            this.audioElement.pause();
            this.audioElement.src = '';
            this.audioElement = null;
        }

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