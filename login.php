<?php
require 'config.php';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify();
    $s = $pdo->prepare('SELECT * FROM users WHERE username=? AND active=1');
    $s->execute([trim($_POST['u'] ?? '')]);
    $u = $s->fetch();
    if (!$u || !password_verify($_POST['p'] ?? '', $u['pass'])) {
        $err = 'Sai tên đăng nhập hoặc mật khẩu.';
    } elseif ($u['vai_tro'] !== 'admin' && ($_POST['vao'] ?? '') === 'quanly') {
        $err = 'Tài khoản lễ tân chỉ được truy cập phân hệ Lễ tân.';
    } else {
        session_regenerate_id(true);
        $_SESSION['u'] = ['id' => $u['id'], 'ho_ten' => $u['ho_ten'], 'vai_tro' => $u['vai_tro']];
        go(($_POST['vao'] ?? '') === 'quanly' ? 'index.php' : 'letan.php');
    }
} ?>
<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Đăng nhập – <?= e(setting('ten_ks', 'Bearmin')) ?></title><link rel="stylesheet" href="assets/style.css"></head><body><div class="lg">
<form method="post"><?= csrf() ?>
  <div class="bar"><?= logo() ?><b style="font-size:1.4rem;color:#0a5fa8"><?= e(setting('ten_ks', 'Bearmin')) ?></b><span class="sp"></span><b>Đăng nhập</b></div>
  <?php if ($err): ?><p class="msg bad"><?= e($err) ?></p><?php endif; ?>
  <label>Tên đăng nhập<input name="u" required autofocus></label>
  <label>Mật khẩu<input name="p" type="password" required></label>
  <div class="two"><button class="bl" name="vao" value="quanly">Vào Quản lý</button><button class="g" name="vao" value="letan">Vào Lễ tân</button></div>
</form></div></body></html>
