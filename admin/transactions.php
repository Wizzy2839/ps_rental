<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/admin_layout.php';
requireAdmin();
$user = currentUser();
$db   = getDB();

// Quick actions
if (isset($_GET['action'],$_GET['id'])) {
    if (!verifyCsrf($_GET['csrf']??'')) { setFlash('error','Token tidak valid.'); redirect('transactions.php'); }
    $id=$_GET['id']; $rental=getRentalById($id);
    if (!$rental) { setFlash('error','Transaksi tidak ditemukan.'); redirect('transactions.php'); }
    switch($_GET['action']){
        case 'activate':
            if ($rental['status']!=='pending'){setFlash('error','Hanya pesanan pending.');break;}
            $now=new DateTime(); $end=getExpectedEndTime($now->format('Y-m-d H:i:s'),$rental['duration_type'],(int)$rental['duration']);
            $db->prepare("UPDATE rentals SET status='active',start_time=?,end_time=?,updated_at=NOW() WHERE id=?")->execute([$now->format('Y-m-d H:i:s'),$end->format('Y-m-d H:i:s'),$id]);
            $db->prepare("UPDATE ps_units SET status='rented' WHERE id=?")->execute([$rental['unit_id']]);
            setFlash('success',"Pesanan #$id diaktifkan.");break;
        case 'complete':
            if ($rental['status']!=='active'){setFlash('error','Hanya pesanan aktif.');break;}
            $now=new DateTime(); $endDt=new DateTime($rental['end_time']);
            $fine=calculateFine((float)$rental['fine_per_hour'],$endDt,$now);
            // ── F&B: hitung total semua pesanan F&B yang belum dibayar ──
            $fbTotal = getFbTotalByRental((int)$rental['id']);
            $total   = (float)$rental['base_cost'] + $fine + $fbTotal;
            $db->prepare("UPDATE rentals SET status='completed',actual_return_time=?,fine_amount=?,total_cost=?,updated_at=NOW() WHERE id=?")->execute([$now->format('Y-m-d H:i:s'),$fine,$total,$id]);
            $db->prepare("UPDATE ps_units SET status='available' WHERE id=?")->execute([$rental['unit_id']]);
            // ── F&B: tandai semua orders F&B sebagai paid ──
            $db->prepare("UPDATE orders SET status='paid', updated_at=NOW() WHERE rental_id=? AND status IN ('pending','delivered')")->execute([$id]);
            // ── GAMIFICATION: Beri EXP ke player ──
            $expResult = addExpToUser((int)$rental['user_id'], $total);
            $expMsg    = $expResult['exp_gained'] > 0 ? " | +{$expResult['exp_gained']} EXP untuk {$rental['user_name']}" : '';
            $rankMsg   = '';
            if ($expResult['rank_up']) {
                $rankMsg = " | RANK UP: {$expResult['old_rank']} ke {$expResult['new_rank']}!";
            }
            $fbMsg = $fbTotal > 0 ? " | F&B: " . rupiah($fbTotal) : '';
            setFlash('success',"Pesanan #$id selesai. Sewa: ".rupiah($rental['base_cost'])." | Denda: ".rupiah($fine).$fbMsg." | Grand Total: ".rupiah($total).$expMsg.$rankMsg);break;
        case 'cancel':
            if (!in_array($rental['status'],['pending','active'])){setFlash('error','Status sudah final.');break;}
            $db->prepare("UPDATE rentals SET status='cancelled',updated_at=NOW() WHERE id=?")->execute([$id]);
            if ($rental['status']==='active') $db->prepare("UPDATE ps_units SET status='available' WHERE id=?")->execute([$rental['unit_id']]);
            setFlash('success',"Pesanan #$id dibatalkan.");break;
    }
    redirect('transactions.php');
}

// Filter & Paginate
$fs=$_GET['status']??''; $search=trim($_GET['q']??''); $df=$_GET['from']??''; $dt=$_GET['to']??'';
$where=[]; $params=[];
if ($fs)    { $where[]='r.status=?'; $params[]=$fs; }
if ($search){ $where[]='(u.name LIKE ? OR p.name LIKE ? OR r.id=?)'; $params[]="%$search%"; $params[]="%$search%"; $params[]=(int)$search; }
if ($df)    { $where[]='DATE(r.created_at)>=?'; $params[]=$df; }
if ($dt)    { $where[]='DATE(r.created_at)<=?'; $params[]=$dt; }
$ws=$where?'WHERE '.implode(' AND ',$where):'';

$per=20; $page=max(1,(int)($_GET['page']??1)); $offset=($page-1)*$per;
$cnt=$db->prepare("SELECT COUNT(*) FROM rentals r JOIN users u ON u.id=r.user_id JOIN ps_units p ON p.id=r.unit_id $ws"); $cnt->execute($params);
$total=(int)$cnt->fetchColumn(); $pages=max(1,ceil($total/$per));

$stmt=$db->prepare("SELECT r.*,u.name AS user_name,u.phone AS user_phone,p.name AS unit_name,p.category AS unit_category,p.fine_per_hour FROM rentals r JOIN users u ON u.id=r.user_id JOIN ps_units p ON p.id=r.unit_id $ws ORDER BY r.created_at DESC LIMIT $per OFFSET $offset");
$stmt->execute($params); $rentals=$stmt->fetchAll();

admin_head('Transaksi');
admin_sidebar('transactions', $user['name']);
admin_main_open('Manajemen Transaksi', 'Admin / Transaksi');
?>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:10px">
    <div>
        <div class="section-title">Semua Transaksi</div>
        <p style="font-size:13px;color:var(--text-lo)"><?= $total ?> total transaksi</p>
    </div>
</div>

<!-- Filter -->
<div class="card" style="margin-bottom:16px">
    <div class="card-body" style="padding:12px 16px">
        <form method="GET" style="display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end">
            <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Cari ID / Nama..." class="form-input" style="width:180px">
            <select name="status" class="form-input" style="width:130px">
                <option value="">Semua Status</option>
                <?php foreach(['pending'=>'Pending','active'=>'Aktif','completed'=>'Selesai','cancelled'=>'Dibatalkan'] as $v=>$l): ?>
                    <option value="<?= $v ?>" <?= $fs===$v?'selected':'' ?>><?= $l ?></option>
                <?php endforeach; ?>
            </select>
            <input type="date" name="from" value="<?= $df ?>" class="form-input" style="width:140px">
            <input type="date" name="to" value="<?= $dt ?>" class="form-input" style="width:140px">
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            <a href="transactions.php" class="btn btn-ghost btn-sm">Reset</a>
        </form>
    </div>
</div>

<!-- Table -->
<div class="card">
    <?php if ($rentals): ?>
    <div style="overflow-x:auto">
        <table>
            <thead><tr>
                <th>#ID</th><th>Pelanggan</th><th>Unit</th><th>Durasi</th><th>Status</th>
                <th>Mulai</th><th>Batas</th><th>Biaya</th><th>Denda</th><th>F&B</th><th>Total</th><th>Aksi</th>
            </tr></thead>
            <tbody>
            <?php foreach ($rentals as $r):
                $isLate=$r['status']==='active'&&$r['end_time']&&new DateTime()>new DateTime($r['end_time']);
                $sb=['pending'=>'badge-yellow','active'=>'badge-blue','completed'=>'badge-green','cancelled'=>'badge-red'];
                $sl=['pending'=>'Pending','active'=>'Aktif','completed'=>'Selesai','cancelled'=>'Dibatalkan'];
            ?>
            <tr style="<?= $isLate?'background:rgba(239,68,68,.04)':'' ?>">
                <td class="mono" style="color:var(--text-lo)">#<?= $r['id'] ?></td>
                <td>
                    <div style="font-weight:600;color:var(--text-hi)"><?= htmlspecialchars($r['user_name']) ?></div>
                    <?php if($r['user_phone']): ?><div style="font-size:10px;color:var(--text-lo)"><?= htmlspecialchars($r['user_phone']) ?></div><?php endif; ?>
                </td>
                <td>
                    <div><?= htmlspecialchars($r['unit_name']) ?></div>
                    <div style="font-size:10px;color:var(--text-lo)"><?= $r['unit_category'] ?></div>
                </td>
                <td class="mono" style="font-size:12px"><?= $r['duration'] ?> <?= $r['duration_type']==='hourly'?'Jam':'Hari' ?></td>
                <td><span class="badge <?= $sb[$r['status']]??'badge-gray' ?>"><?= $sl[$r['status']]??$r['status'] ?></span></td>
                <td class="mono text-muted" style="font-size:11px"><?= $r['start_time']?fmtDate($r['start_time']):'-' ?></td>
                <td class="mono" style="font-size:11px;color:<?= $isLate?'#f87171':($r['end_time']?'var(--text)':'var(--text-lo)') ?>">
                    <?= $r['end_time']?fmtDate($r['end_time']):'-' ?><?= $isLate?' <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="#f87171" style="display:inline;vertical-align:middle"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>':'' ?>
                </td>
                <td class="mono"><?= rupiah($r['base_cost']) ?></td>
                <td class="mono" style="color:<?= $r['fine_amount']>0?'#f87171':'var(--text-lo)' ?>"><?= $r['fine_amount']>0?rupiah($r['fine_amount']):'-' ?></td>
                <td class="mono" style="color:<?php
                    $fbAmt = ($r['status']==='active'||$r['status']==='completed') ? getFbTotalByRental((int)$r['id']) : 0;
                    echo $fbAmt>0?'#a78bfa':'var(--text-lo)';
                ?>"><?= $fbAmt>0?rupiah($fbAmt):'-' ?></td>
                <td class="mono" style="font-weight:700;color:var(--accent-hi)"><?= rupiah($r['total_cost']) ?></td>
                <td>
                    <div style="display:flex;flex-direction:column;gap:3px;min-width:80px">
                        <?php if ($r['status']==='pending'): ?>
                            <a href="?action=activate&id=<?= $r['id'] ?>&csrf=<?= csrfToken() ?>" class="btn btn-success btn-xs" onclick="return confirm('Aktifkan?')">Aktifkan</a>
                            <a href="?action=cancel&id=<?= $r['id'] ?>&csrf=<?= csrfToken() ?>" class="btn btn-danger btn-xs" onclick="return confirm('Batalkan?')">Batalkan</a>
                        <?php elseif ($r['status']==='active'): ?>
                            <a href="?action=complete&id=<?= $r['id'] ?>&csrf=<?= csrfToken() ?>" class="btn btn-primary btn-xs" onclick="return confirm('Selesaikan dan hitung denda?')">Selesai</a>
                            <a href="?action=cancel&id=<?= $r['id'] ?>&csrf=<?= csrfToken() ?>" class="btn btn-danger btn-xs" onclick="return confirm('Batalkan?')">Batalkan</a>
                        <?php else: ?>
                            <span style="font-size:11px;color:var(--text-lo)">—</span>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($pages>1): ?>
    <div style="padding:12px 16px;border-top:1px solid var(--border);display:flex;align-items:center;justify-content:space-between">
        <span style="font-size:12px;color:var(--text-lo)">Halaman <?= $page ?> dari <?= $pages ?></span>
        <div class="pag">
            <?php for($p=1;$p<=$pages;$p++):
                $q=array_merge($_GET,['page'=>$p]); $url='?'.http_build_query($q);
            ?>
                <?php if($p===$page): ?><span class="on"><?= $p ?></span>
                <?php else: ?><a href="<?= $url ?>"><?= $p ?></a><?php endif; ?>
            <?php endfor; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php else: ?>
        <div style="padding:40px;text-align:center;color:var(--text-lo);font-size:13px">Tidak ada transaksi ditemukan.</div>
    <?php endif; ?>
</div>

<?php admin_footer(); ?>