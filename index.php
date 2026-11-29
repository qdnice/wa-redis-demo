<?php
$config = require __DIR__ . '/config.php';
$error = '';
$ok = isset($_GET['ok']);
$messages = [];
$visits = 0;
$total = 0;
$version = '—';
$connected = false;

if (!extension_loaded('redis')) {
    $error = 'PHP Redis 扩展未安装，请安装 php-redis 后重试。';
} else {
    try {
        $redis = new Redis();
        $redis->connect($config['host'], $config['port'], 2.5);
        $connected = true;
        $prefix = $config['prefix'];
        $visits = (int)$redis->incr($prefix . 'visits');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['name'] ?? '访客');
            $text = trim($_POST['message'] ?? '');
            if ($text === '') {
                $error = '留言内容不能为空';
            } else {
                $item = [
                    'name' => $name === '' ? '访客' : mb_substr($name, 0, 20, 'UTF-8'),
                    'message' => mb_substr($text, 0, 300, 'UTF-8'),
                    'time' => time(),
                ];
                $redis->rPush($prefix . 'messages', json_encode($item, JSON_UNESCAPED_UNICODE));
                $redis->lTrim($prefix . 'messages', -49, -1);
                header('Location: ?ok=1');
                exit;
            }
        }

        if ((int)$redis->lLen($prefix . 'messages') === 0) {
            $seed = [
                ['name' => '网英平台', 'message' => '欢迎来到 Redis 演示站，这条消息保存在 Redis List 中。', 'time' => time() - 120],
                ['name' => '系统', 'message' => '页面每次访问都会执行 INCR，计数器实时增长。', 'time' => time() - 60],
                ['name' => '访客', 'message' => '你可以在右侧写入一条留言，刷新后仍然存在。', 'time' => time() - 10],
            ];
            foreach ($seed as $s) {
                $redis->rPush($prefix . 'messages', json_encode($s, JSON_UNESCAPED_UNICODE));
            }
        }

        $raw = $redis->lRange($prefix . 'messages', 0, 9);
        foreach (array_reverse($raw) as $one) {
            $row = json_decode($one, true);
            if (is_array($row)) {
                $messages[] = $row;
            }
        }
        $total = (int)$redis->lLen($prefix . 'messages');
        $info = $redis->info('server');
        $version = $info['redis_version'] ?? 'Redis';
    } catch (Throwable $e) {
        $error = 'Redis 连接失败：' . $e->getMessage();
    }
}
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Redis 演示站 · 网英平台</title>
<style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;background:radial-gradient(circle at 12% 8%,#3a1020 0,#140b16 38%,#080b14 100%);color:#f1e9ef;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","Microsoft YaHei",sans-serif}
.wrap{max-width:1040px;margin:0 auto;padding:44px 20px 72px}.hero{display:flex;justify-content:space-between;align-items:flex-end;gap:20px;margin-bottom:24px}
.badge{display:inline-flex;gap:8px;align-items:center;padding:7px 12px;border-radius:999px;background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.32);color:#fca5a5;font-size:12px}.dot{width:7px;height:7px;border-radius:50%;background:#ef4444;box-shadow:0 0 10px #ef4444}
h1{font-size:32px;margin:12px 0 8px}.lead{color:#b9a6b2;margin:0;line-height:1.8;font-size:14px}.meta{text-align:right;color:#8d7583;font-size:12px;line-height:2}
.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:18px}.stat{background:#160e19;border:1px solid #3a2433;border-radius:14px;padding:16px}.stat b{display:block;font-size:26px;color:#fecaca;margin-top:4px}.stat span{font-size:12px;color:#a88a99}
.grid{display:grid;grid-template-columns:1.4fr 1fr;gap:18px;align-items:start}.card{background:#140d18;border:1px solid #392434;border-radius:16px;padding:20px}.card h2{margin:0 0 14px;font-size:16px}
.msg{padding:10px 13px;border-radius:9px;font-size:13px;margin-bottom:14px}.ok{background:rgba(34,197,94,.12);border:1px solid rgba(34,197,94,.3);color:#86efac}.err{background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.3);color:#fca5a5}
.item{padding:13px 0;border-bottom:1px solid #2c1d28}.item:last-child{border:0;padding-bottom:0}.item b{color:#fbcfe8}.item p{margin:6px 0 0;color:#c7b2bf;font-size:13px;line-height:1.7}.item small{float:right;color:#866a7a;font-size:11px}
input,textarea{width:100%;background:#0c0810;border:1px solid #432d3b;border-radius:9px;color:#f1e9ef;padding:10px 12px;margin-bottom:10px;font:inherit;font-size:13px}textarea{min-height:110px;resize:vertical}
button{width:100%;border:0;border-radius:9px;background:#dc2626;color:#fff;padding:11px;font-weight:700;cursor:pointer}button:hover{background:#b91c1c}
.hint{color:#866a7a;font-size:12px;line-height:1.7;margin:10px 0 0}
@media(max-width:760px){.grid{grid-template-columns:1fr}.hero{display:block}.meta{text-align:left;margin-top:12px}.stats{grid-template-columns:1fr 1fr 1fr}}
</style>
</head>
<body>
<div class="wrap">
<div class="hero">
<div>
<div class="badge"><span class="dot"></span> Redis · Git 部署</div>
<h1>Redis 演示站</h1>
<p class="lead">访客计数、消息列表全部来自 Redis。<br>无需 MySQL，写入后刷新仍然保留。</p>
</div>
<div class="meta">连接：<?php echo e($config['host'] . ':' . $config['port']); ?><br>版本：<?php echo e($version); ?><br>PHP：<?php echo e(PHP_VERSION); ?></div>
</div>
<div class="stats">
<div class="stat"><span>站点访问次数</span><b><?php echo number_format($visits); ?></b></div>
<div class="stat"><span>留言总数</span><b><?php echo number_format($total); ?></b></div>
<div class="stat"><span>连接状态</span><b style="font-size:18px;color:<?php echo $connected ? '#4ade80' : '#f87171'; ?>"><?php echo $connected ? '正常' : '异常'; ?></b></div>
</div>
<?php if ($ok): ?><div class="msg ok" id="flashMsg">留言已写入 Redis</div><?php endif; ?>
<?php if ($error): ?><div class="msg err"><?php echo e($error); ?></div><?php endif; ?>
<div class="grid">
<div class="card"><h2>最新留言</h2>
<?php if (!$messages): ?><p class="hint">暂无留言，先从右侧写入一条。</p><?php else: foreach ($messages as $m): ?>
<div class="item"><small><?php echo e(date('m-d H:i', (int)($m['time'] ?? time()))); ?></small><b><?php echo e($m['name'] ?? '访客'); ?></b><p><?php echo nl2br(e($m['message'] ?? '')); ?></p></div>
<?php endforeach; endif; ?>
<p class="hint">Redis List：<?php echo e($config['prefix']); ?>messages，最多保留 50 条。</p>
</div>
<div class="card"><h2>写入 Redis</h2>
<form method="post"><input name="name" placeholder="你的名字" maxlength="20"><textarea name="message" placeholder="写一条留言，保存到 Redis…" maxlength="300" required></textarea><button type="submit">写入 Redis</button></form>
<p class="hint">每次访问执行 INCR 计数；留言使用 RPUSH 写入 List。</p>
</div>
</div>
</div>
<?php if ($ok): ?><script>setTimeout(function(){var m=document.getElementById('flashMsg');if(m){m.style.transition='opacity .25s';m.style.opacity='0';setTimeout(function(){m.style.display='none';},260);}},2000);</script><?php endif; ?>
</body>
</html>
