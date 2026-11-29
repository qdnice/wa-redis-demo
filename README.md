# wa-redis-demo

Redis + PHP Git 部署演示站。

## 功能

- 页面访问计数：`INCR`
- 留言列表：`RPUSH` / `LRANGE`
- 最多保留 50 条留言
- 页面实时显示 Redis 连接状态和版本

## 默认连接

```text
127.0.0.1:6379
键前缀：wa:redis-demo:
```

## 环境变量

```text
REDIS_HOST
REDIS_PORT
REDIS_PREFIX
```

## 面板部署

- 网站 → 添加站点 → Git 部署
- 仓库：`https://github.com/qdnice/wa-redis-demo.git`
- 分支：`main`
- PHP 版本：8.5

需要 PHP Redis 扩展：

```bash
apt install php8.5-redis
systemctl reload php8.5-fpm
```
