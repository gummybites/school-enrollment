<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Students<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Students</h1>
    <a class="btn btn-primary" href="<?= site_url('students/new') ?>">New student</a>
</div>
<form method="get" action="<?= site_url('students') ?>" class="mb-3">
    <input class="form-control" type="search" name="q" id="student-search" value="<?= esc($q) ?>" placeholder="Search by name or student number" data-url="<?= site_url('students') ?>" aria-label="Search students">
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Student no.</th><th>Name</th><th>Program</th><th>Year</th><th>Status</th></tr></thead>
    <tbody id="student-rows"><?= view('students/_rows') ?></tbody>
</table></div></div>
<?= $this->endSection() ?>
