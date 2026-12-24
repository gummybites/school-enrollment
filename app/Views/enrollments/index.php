<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Enrollments<?= $this->endSection() ?>
<?= $this->section('content') ?>
<h1 class="h3">Enrollments</h1>
<p class="text-secondary"><?= esc($term['name']) ?>. To start one, open a student record.</p>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Student no.</th><th>Name</th><th>Status</th><th>Units</th><th class="text-end">Total</th></tr></thead>
    <tbody>
    <?php foreach ($enrollments as $e): ?>
        <tr>
            <td><a href="<?= site_url('enrollments/' . $e['id']) ?>"><?= esc($e['student_no']) ?></a></td>
            <td><?= esc(student_name($e)) ?></td>
            <td><?= esc($e['status']) ?></td>
            <td><?= esc($e['total_units']) ?></td>
            <td class="text-end"><?= $e['total'] === null ? '' : peso($e['total']) ?></td>
        </tr>
    <?php endforeach ?>
    </tbody>
</table></div></div>
<?= $this->endSection() ?>
