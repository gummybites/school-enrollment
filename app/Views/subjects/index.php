<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Subjects<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Subjects</h1>
    <?php if (has_role('admin')): ?><a class="btn btn-primary" href="<?= site_url('subjects/new') ?>">New subject</a><?php endif ?>
</div>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Code</th><th>Title</th><th>Units</th><th>Lab units</th><th>Prerequisites</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($subjects as $s): ?>
        <tr>
            <td><?= esc($s['code']) ?></td><td><?= esc($s['title']) ?></td><td><?= esc($s['units']) ?></td><td><?= esc($s['lab_units']) ?></td>
            <td><?= esc(implode(', ', $s['prerequisites'])) ?></td>
            <td class="text-end"><?php if (has_role('admin')): ?><a href="<?= site_url("subjects/{$s['id']}/edit") ?>">Edit</a><?php endif ?></td>
        </tr>
    <?php endforeach ?>
    </tbody>
</table></div></div>
<?= $this->endSection() ?>
