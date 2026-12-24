<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Dashboard<?= $this->endSection() ?>
<?= $this->section('content') ?>
<h1 class="h3">Dashboard</h1>
<p class="text-secondary"><?= esc($term['name']) ?></p>
<div class="row g-3 mb-4">
    <?php foreach (['Active students' => $students, 'Draft enrollments' => $drafts, 'Assessed enrollments' => $assessed] as $label => $value): ?>
        <div class="col-sm-4"><div class="card"><div class="card-body"><div class="display-6"><?= esc($value) ?></div><?= esc($label) ?></div></div></div>
    <?php endforeach ?>
</div>
<div class="card"><div class="card-header">Section fill</div>
<div class="table-responsive"><table class="table table-sm align-middle mb-0">
    <thead><tr><th>Section</th><th>Title</th><th class="w-25">Seats</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($sections as $s): ?>
        <tr>
            <td><?= esc($s['subject_code']) ?>-<?= esc($s['code']) ?></td>
            <td><?= esc($s['title']) ?></td>
            <td><div class="progress" role="progressbar" aria-label="Seats filled"><div class="progress-bar <?= $s['enrolled_count'] >= $s['capacity'] ? 'bg-danger' : '' ?>" style="width: <?= (int) round($s['enrolled_count'] / $s['capacity'] * 100) ?>%"></div></div></td>
            <td class="text-end"><?= esc($s['enrolled_count']) ?> / <?= esc($s['capacity']) ?></td>
        </tr>
    <?php endforeach ?>
    </tbody>
</table></div></div>
<?= $this->endSection() ?>
