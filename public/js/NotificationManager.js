class NotificationManager {
    constructor() {
        this.permission = null;
        this.init();
    }

    async init() {
        // 检查浏览器支持
        if (!('Notification' in window)) {
            console.warn('此浏览器不支持通知功能');
            return;
        }

        // 检查当前权限状态
        this.permission = Notification.permission;

        if (this.permission === 'default') {
            console.log('通知权限尚未请求，将在用户交互时请求权限');
        } else if (this.permission === 'granted') {
            console.log('通知权限已授予');
        } else {
            console.log('通知权限已被拒绝');
        }
    }

    // 请求通知权限
    async requestPermission() {
        if (!('Notification' in window)) {
            return 'unsupported';
        }

        if (this.permission !== 'default') {
            return this.permission;
        }

        try {
            this.permission = await Notification.requestPermission();
            console.log('通知权限状态:', this.permission);
            return this.permission;
        } catch (error) {
            console.error('请求通知权限失败:', error);
            return 'denied';
        }
    }

    // 发送通知
    send(title, options = {}) {
        if (!('Notification' in window)) {
            return null;
        }

        // 默认选项
        const defaultOptions = {
            icon: '/favicon.ico',
            badge: '/favicon.ico',
            timestamp: Date.now(),
            requireInteraction: false, // 是否持续显示直到用户交互
            silent: false, // 是否静音
        };

        const notificationOptions = {...defaultOptions, ...options};

        // 检查权限
        if (this.permission !== 'granted') {
            console.warn('通知权限未授予，无法发送通知');
            return null;
        }

        try {
            const notification = new Notification(title, notificationOptions);

            // 添加点击事件
            notification.onclick = () => {
                console.log('通知被点击');
                notification.close();
                // 可以在这里添加点击通知后的行为，比如聚焦到特定页面
                if (options.onclick) {
                    options.onclick();
                }
            };

            // 自动关闭（除非需要用户交互）
            if (!notificationOptions.requireInteraction) {
                setTimeout(() => {
                    notification.close();
                }, notificationOptions.duration || 5000);
            }

            return notification;
        } catch (error) {
            console.error('创建通知失败:', error);
            return null;
        }
    }

    // 检查是否支持通知
    isSupported() {
        return 'Notification' in window;
    }

    // 检查权限状态
    getPermission() {
        return this.permission;
    }
}