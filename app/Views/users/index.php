<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Users<?= $this->endSection() ?>
<?= $this->section('content') ?>
<h1 class="h3">User accounts</h1>
<div class="card mb-3"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Username</th><th>Name</th><th>Role</th><th>Student</th><th>Active</th><th>New password</th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
        <tr>
            <td><?= esc($u['username']) ?></td><td><?= esc($u['full_name']) ?></td><td><?= esc($u['role']) ?></td><td><?= esc($u['student_no']) ?></td>
            <td>
                <?= form_open('users/' . $u['id']) ?>
                    <button class="btn btn-sm <?= $u['is_active'] ? 'btn-outline-secondary' : 'btn-outline-success' ?>" name="action" value="<?= $u['is_active'] ? 'deactivate' : 'activate' ?>"><?= $u['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                <?= form_close() ?>
            </td>
            <td>
                <?= form_open('users/' . $u['id'], ['class' => 'd-flex gap-2']) ?>
                    <input class="form-control form-control-sm" type="password" name="password" minlength="10" autocomplete="new-password" aria-label="New password for <?= esc($u['username'], 'attr') ?>" required>
                    <button class="btn btn-sm btn-outline-primary" name="action" value="password">Set</button>
                <?= form_close() ?>
            </td>
        </tr>
    <?php endforeach ?>
    </tbody>
</table></div></div>
<?= form_open('users', ['class' => 'card card-body']) ?>
    <h2 class="h5">New account</h2>
    <div class="row g-2">
        <div class="col-md-2"><input class="form-control" name="username" placeholder="Username" aria-label="Username" required></div>
        <div class="col-md-3"><input class="form-control" name="full_name" placeholder="Full name" aria-label="Full name" required></div>
        <div class="col-md-2"><select class="form-select" name="role" aria-label="Role"><option>registrar</option><option>admin</option><option>student</option></select></div>
        <div class="col-md-3"><select class="form-select" name="student_id" aria-label="Student record"><option value="">Student record (students only)</option><?php foreach ($students as $s): ?><option value="<?= $s['id'] ?>"><?= esc(student_name($s)) ?></option><?php endforeach ?></select></div>
        <div class="col-md-2"><input class="form-control" type="password" name="password" placeholder="Password" aria-label="Password" minlength="10" autocomplete="new-password" required></div>
    </div>
    <div class="mt-3"><button class="btn btn-primary">Create account</button></div>
<?= form_close() ?>
<?= $this->endSection() ?>
