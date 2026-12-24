<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Sections<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h1 class="h3 mb-0">Sections</h1><div class="text-secondary"><?= esc($term['name']) ?></div></div>
    <?php if (has_role('admin')): ?><a class="btn btn-primary" href="<?= site_url('sections/new') ?>">New section</a><?php endif ?>
</div>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Section</th><th>Title</th><th>Schedule</th><th>Room</th><th>Instructor</th><th>Enrolled</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($sections as $s): ?>
        <tr>
            <td><?= esc($s['subject_code']) ?>-<?= esc($s['code']) ?></td><td><?= esc($s['title']) ?></td>
            <td class="text-nowrap"><?= esc(schedule_text($s)) ?></td><td><?= esc($s['room']) ?></td><td><?= esc($s['instructor']) ?></td>
            <td><?= esc($s['enrolled_count']) ?> / <?= esc($s['capacity']) ?></td>
            <td class="text-end"><?php if (has_role('admin')): ?><a href="<?= site_url("sections/{$s['id']}/edit") ?>">Edit</a><?php endif ?></td>
        </tr>
    <?php endforeach ?>
    </tbody>
</table></div></div>
<?= $this->endSection() ?>
