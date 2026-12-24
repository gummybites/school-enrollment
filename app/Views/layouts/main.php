<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <title><?= $this->renderSection('title') ?> · Northfield College</title>
    <link rel="stylesheet" href="<?= base_url('assets/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app.css') ?>">
</head>
<body class="bg-body-tertiary">
<?php $user = current_user(); ?>
<?php if ($user !== null): ?>
<nav class="navbar navbar-expand-md bg-primary" data-bs-theme="dark">
    <div class="container">
        <a class="navbar-brand" href="<?= site_url('/') ?>">Northfield College</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav me-auto">
                <?php
                $links = $user['role'] === 'student'
                    ? ["students/{$user['student_id']}" => 'My record']
                    : ['students' => 'Students', 'enrollments' => 'Enrollments', 'subjects' => 'Subjects', 'sections' => 'Sections'];
                if ($user['role'] === 'admin') {
                    $links += ['fees' => 'Fees', 'users' => 'Users'];
                }
                ?>
                <?php foreach ($links as $path => $label): ?>
                    <li class="nav-item"><a class="nav-link <?= url_is($path . '*') ? 'active' : '' ?>" href="<?= site_url($path) ?>"><?= esc($label) ?></a></li>
                <?php endforeach ?>
            </ul>
            <span class="navbar-text me-3"><?= esc($user['full_name']) ?> (<?= esc($user['role']) ?>)</span>
            <?= form_open('logout', ['class' => 'd-inline']) ?><button class="btn btn-sm btn-outline-light">Sign out</button><?= form_close() ?>
        </div>
    </div>
</nav>
<?php endif ?>
<main class="container py-4">
    <div id="flash" aria-live="polite">
        <?php if (session('message')): ?><div class="alert alert-success"><?= esc(session('message')) ?></div><?php endif ?>
        <?php if (session('errors')): ?>
            <div class="alert alert-danger"><?php foreach (session('errors') as $error): ?><div><?= esc($error) ?></div><?php endforeach ?></div>
        <?php endif ?>
    </div>
    <?= $this->renderSection('content') ?>
</main>
<script src="<?= base_url('assets/jquery.min.js') ?>"></script>
<script src="<?= base_url('assets/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= base_url('assets/app.js') ?>"></script>
</body>
</html>
