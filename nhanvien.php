<?php
require 'config.php'; need(true);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify();
    $a = $_POST['a'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $pw = $_POST['pass'] ?? '';
    try {
        if ($a === 'add' || $a === 'pw') {
            if (strlen($pw) < 6) throw new Exception('Mật khẩu phải có từ 6 ký tự trở lên.');
        }
        if ($a === 'add') {
            if (!preg_match('/^[a-z0-9_.]{3,30}$/i', $_POST['username'] ?? '') || trim($_POST['ho_ten'] ?? '') === '') {
                throw new Exception('Tên đăng nhập 3-30 ký tự không dấu và phải nhập họ tên.');
            }
            $pdo->prepare('INSERT INTO users (username, pass, ho_ten, vai_tro) VALUES (?,?,?,?)')
                ->execute([$_POST['username'], password_hash($pw, PASSWORD_DEFAULT), trim($_POST['ho_ten']), ($_POST['vai_tro'] ?? '') === 'admin' ? 'admin' : 'letan']);
            flash('Đã thêm tài khoản nhân viên.');
        } elseif ($a === 'pw') {
            $pdo->prepare('UPDATE users SET pass=? WHERE id=?')->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
            flash('Đã đổi mật khẩu.');
        } elseif ($a === 'toggle' && $id != $_SESSION['u']['id']) {
            $pdo->prepare('UPDATE users SET active=1-active WHERE id=?')->execute([$id]);
            flash('Đã cập nhật trạng thái tài khoản.');
        }
    } catch (Exception $x) {
        flash($x instanceof PDOException ? 'Tên đăng nhập đã tồn tại.' : $x->getMessage(), true);
    }
    go('nhanvien.php');
}
$us = $pdo->query('SELECT * FROM users ORDER BY id')->fetchAll();
top('Nhân viên', 'nv'); ?>
<h1>Tài khoản nhân viên</h1>
<form method="post" class="card"><?= csrf() ?><input type="hidden" name="a" value="add"><b>Thêm tài khoản mới</b>
  <div class="two">
    <label>Tên đăng nhập<input name="username" required></label>
    <label>Họ tên<input name="ho_ten" required></label>
    <label>Vai trò<select name="vai_tro"><option value="letan">Lễ tân</option><option value="admin">Quản lý</option></select></label>
    <label>Mật khẩu (từ 6 ký tự)<input name="pass" type="password" required></label>
  </div>
  <div><button class="g">Thêm tài khoản</button></div>
</form>

<div class="card tw"><table><tr><th>Tên đăng nhập</th><th>Họ tên</th><th>Vai trò</th><th>Trạng thái</th><th>Đổi mật khẩu</th><th></th></tr>
<?php foreach ($us as $u): ?>
<tr>
  <td><b><?= e($u['username']) ?></b></td>
  <td><?= e($u['ho_ten']) ?></td>
  <td><?= $u['vai_tro'] === 'admin' ? 'Quản lý' : 'Lễ tân' ?></td>
  <td><span class="tag <?= $u['active'] ? 'cs' : 'ct' ?>"><?= $u['active'] ? 'Đang dùng' : 'Đã khóa' ?></span></td>
  <td><form method="post" class="ac"><?= csrf() ?><input type="hidden" name="a" value="pw"><input type="hidden" name="id" value="<?= $u['id'] ?>"><input type="password" name="pass" placeholder="Mật khẩu mới" style="width:150px"><button class="bl">Đổi</button></form></td>
  <td><?php if ($u['id'] != $_SESSION['u']['id']): ?><form method="post"><?= csrf() ?><input type="hidden" name="a" value="toggle"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="rd"><?= $u['active'] ? 'Khóa' : 'Mở khóa' ?></button></form><?php endif; ?></td>
</tr>
<?php endforeach; ?></table></div>
<?php bottom();
