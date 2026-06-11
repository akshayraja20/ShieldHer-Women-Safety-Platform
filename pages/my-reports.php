<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$uid = (int)$_SESSION['user_id'];
$reports = $conn->query("SELECT * FROM incident_reports WHERE user_id=$uid ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
?>
<?php include '../includes/header.php'; ?>
<script>window.APP_URL = '<?= APP_URL ?>';</script>

<div class="page-wrap">
  <div class="container" style="max-width:800px">
    <div class="page-header anim-fade-up">
      <div class="flex-between">
        <div>
          <h1>📋 My Reports</h1>
          <p><?= count($reports) ?> incident report(s) filed</p>
        </div>
        <a href="<?= APP_URL ?>/pages/report.php" class="btn btn-primary btn-sm">+ New Report</a>
      </div>
    </div>

    <?php if (empty($reports)): ?>
      <div class="alert alert-info anim-fade-up">
        No reports yet. <a href="<?= APP_URL ?>/pages/report.php">File your first report →</a>
      </div>
    <?php endif; ?>

    <?php foreach ($reports as $i => $r): ?>
    <div class="card card-stagger" style="margin-bottom:18px;animation-delay:<?= $i*.09 ?>s">
      <div class="flex-between" style="margin-bottom:12px">
        <h3 style="font-size:17px;margin:0"><?= sanitize($r['title']) ?></h3>
        <span class="badge <?= $r['status']==='reviewed'?'badge-success':($r['status']==='closed'?'badge-info':'badge-warning') ?>">
          <?= ucfirst($r['status']) ?>
        </span>
      </div>
      <p style="font-size:14px;margin-bottom:12px"><?= sanitize($r['description']) ?></p>
      <?php if ($r['image_path']): ?>
        <img src="<?= APP_URL . '/' . sanitize($r['image_path']) ?>" alt="Incident photo"
          style="max-height:200px;border-radius:var(--radius);object-fit:cover;margin-bottom:12px;border:1px solid var(--border)">
      <?php endif; ?>
      <div style="font-size:12px;color:var(--text3)">
        📅 <?= date('d M Y, h:i A', strtotime($r['created_at'])) ?>
        <?= ($r['latitude'] && $r['longitude']) ? '&nbsp;•&nbsp; 📍 ' . number_format($r['latitude'],4) . ', ' . number_format($r['longitude'],4) : '' ?>
      </div>
    </div>
    <?php endforeach; ?>

  </div>
</div>

<?php include '../includes/footer.php'; ?>
