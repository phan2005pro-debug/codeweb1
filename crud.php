<?php
// Bộ CRUD dùng chung: danh sách + lọc bên trái + hộp thoại thêm/sửa + ngừng kinh doanh/xóa
function crud(array $c) {
    global $pdo;
    $t = $c['table'];
    $S = $c['st'] ?? ['Đang kinh doanh', 'Ngừng kinh doanh']; // nhãn trạng thái
    $T = $c['tg'] ?? ['Ngừng', 'Mở lại']; // nhãn nút đổi trạng thái
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify();
        $a = $_POST['a'] ?? '';
        $id = (int)($_POST['id'] ?? 0);
        try {
            if ($a === 'save') {
                $v = [];
                foreach ($c['fields'] as $k => $f) {
                    [$l, $ty, $req, $o] = array_pad($f, 4, null);
                    $x = trim($_POST[$k] ?? '');
                    if ($req && $x === '') throw new Exception("Vui lòng nhập $l.");
                    if ($ty === 'number') $v[$k] = (int)$x;
                    elseif ($ty === 'select') $v[$k] = isset($o[$x]) ? $x : null;
                    else $v[$k] = $x === '' ? null : $x;
                }
                $ks = array_keys($v);
                if ($id) {
                    $pdo->prepare("UPDATE $t SET " . implode('=?,', $ks) . '=? WHERE id=?')->execute([...array_values($v), $id]);
                } else {
                    $pdo->prepare("INSERT INTO $t (" . implode(',', $ks) . ') VALUES (' . implode(',', array_fill(0, count($ks), '?')) . ')')->execute(array_values($v));
                    $id = $pdo->lastInsertId();
                }
                if (isset($c['prefix'])) // mã tự động: HP000001, SP000008...
                    $pdo->prepare("UPDATE $t SET ma=CONCAT(?,LPAD(id,6,'0')) WHERE id=? AND ma IS NULL")->execute([$c['prefix'], $id]);
                flash('Đã lưu.');
            } elseif ($a === 'toggle') {
                $pdo->prepare("UPDATE $t SET active=1-active WHERE id=?")->execute([$id]);
                flash('Đã đổi trạng thái.');
            } elseif ($a === 'del') {
                $pdo->prepare("DELETE FROM $t WHERE id=?")->execute([$id]);
                flash('Đã xóa.');
            }
        } catch (Exception $x) {
            flash($x instanceof PDOException
                ? ([1062 => 'Mã hoặc tên đã tồn tại.', 1451 => 'Đang được dùng nên không xóa được. Hãy chọn Ngừng kinh doanh.'][$x->errorInfo[1]] ?? 'Lỗi cơ sở dữ liệu.')
                : $x->getMessage(), true);
        }
        go($_SERVER['REQUEST_URI']);
    }

    $st = $_GET['st'] ?? '1'; $q = trim($_GET['q'] ?? ''); $w = []; $p = [];
    if ($st !== 'all') { $w[] = "$t.active=?"; $p[] = (int)$st; }
    $s = $pdo->prepare($c['sql'] . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY ' . ($c['order'] ?? "$t.id DESC"));
    $s->execute($p);
    $rows = $s->fetchAll();
    if ($q !== '') {
        $rows = array_values(array_filter($rows, function ($r) use ($c, $q) {
            $parts = [];
            foreach ($c['search'] as $col) {
                $parts[] = $r[$col] ?? '';
            }
            return fuzzy_match(implode(' ', $parts), $q);
        }));
    }

    top($c['title'], $c['page']); ?>
<div class="lay"><aside>
<form class="card"><b>Tìm kiếm</b><input name="q" value="<?= e($q) ?>" placeholder="Nhập từ khóa"><input type="hidden" name="st" value="<?= e($st) ?>"><button class="bl">Tìm</button></form>
<form class="card"><b>Trạng thái</b><?php foreach (['1' => $S[0], '0' => $S[1], 'all' => 'Tất cả'] as $k => $l): ?>
<label class="ra"><input type="radio" name="st" value="<?= $k ?>" <?= (string)$st === (string)$k ? 'checked' : '' ?> onchange="this.form.submit()"><?= $l ?></label><?php endforeach; ?>
<input type="hidden" name="q" value="<?= e($q) ?>"></form>
</aside><section>
<div class="bar"><h1><?= e($c['title']) ?></h1><?= $c['tabs'] ?? '' ?><span class="sp"></span><button class="g" onclick="openF(null)">+ Thêm mới</button></div>
<div class="card tw"><table><tr><?php foreach ($c['cols'] as $l): ?><th><?= $l ?></th><?php endforeach; ?><th>Trạng thái</th><th></th></tr>
<?php foreach ($rows as $r): ?><tr><?php foreach ($c['cols'] as $k => $l): ?><td><?= in_array($k, $c['money'] ?? []) ? vnd($r[$k]) : e($r[$k]) ?></td><?php endforeach; ?>
<td><?= $S[$r['active'] ? 0 : 1] ?></td>
<td class="ac"><button class="g" data-r="<?= e(json_encode($r)) ?>" onclick="openF(JSON.parse(this.dataset.r))">Sửa</button>
<form method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
<button class="rd" name="a" value="toggle"><?= $T[$r['active'] ? 0 : 1] ?></button>
<button class="rd" name="a" value="del" onclick="return confirm('Xóa dòng này?')">Xóa</button></form></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="<?= count($c['cols']) + 2 ?>" class="mu">Không có dữ liệu phù hợp.</td></tr><?php endif; ?></table></div>

<dialog id="dlg"><form method="post"><h3>Thêm mới</h3><?= csrf() ?><input type="hidden" name="a" value="save"><input type="hidden" name="id" value="0">
<?php foreach ($c['fields'] as $k => $f): [$l, $ty, $req, $o] = array_pad($f, 4, null); ?>
<label><?= e($l) ?><?= $req ? ' *' : '' ?>
<?php if ($ty === 'select'): ?><select name="<?= $k ?>"><option value="">--Lựa chọn--</option><?php foreach ($o as $ov => $ol): ?><option value="<?= e($ov) ?>"><?= e($ol) ?></option><?php endforeach; ?></select>
<?php elseif ($ty === 'textarea'): ?><textarea name="<?= $k ?>" rows="3"></textarea>
<?php else: ?><input name="<?= $k ?>" type="<?= $ty ?>" <?= $req ? 'required' : '' ?>><?php endif; ?></label>
<?php endforeach; ?>
<div class="bt"><button class="g">Lưu</button><button type="button" class="gy" onclick="dlg.close()">Bỏ qua</button></div></form></dialog>
<script>
function openF(r){const f=dlg.querySelector('form');f.reset();f.elements['id'].value=r?r.id:0;dlg.querySelector('h3').textContent=r?'Sửa':'Thêm mới';
if(r)for(const k in r)if(f.elements[k]&&k!='a'&&k!='t')f.elements[k].value=r[k]??'';dlg.showModal()}
</script></section></div>
<?php bottom();
}