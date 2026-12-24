<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Sign in<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-md-5 col-lg-4">
        <div class="card shadow-sm mt-4"><div class="card-body">
            <h1 class="h4">Northfield College</h1>
            <p class="text-secondary">Enrollment system (demo, fictional data)</p>
            <?= form_open('login') ?>
                <label class="form-label" for="username">Username</label>
                <input class="form-control mb-3" id="username" name="username" value="<?= esc(old('username')) ?>" autocomplete="username" required autofocus>
                <label class="form-label" for="password">Password</label>
                <input class="form-control mb-3" type="password" id="password" name="password" autocomplete="current-password" required>
                <button class="btn btn-primary w-100">Sign in</button>
            <?= form_close() ?>
        </div></div>
    </div>
</div>
<?= $this->endSection() ?>
