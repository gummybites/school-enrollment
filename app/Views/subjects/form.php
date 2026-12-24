<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Subject<?= $this->endSection() ?>
<?= $this->section('content') ?>
<h1 class="h3"><?= $subject ? 'Edit ' . esc($subject['code']) : 'New subject' ?></h1>
<?php $value = static fn (string $key, $default = '') => esc(old($key, $subject[$key] ?? $default)); ?>
<?= form_open($subject ? 'subjects/' . $subject['id'] : 'subjects', ['class' => 'card card-body']) ?>
<div class="row g-3">
    <div class="col-md-3"><label class="form-label" for="code">Code</label><input class="form-control" id="code" name="code" value="<?= $value('code') ?>" required></div>
    <div class="col-md-5"><label class="form-label" for="title">Title</label><input class="form-control" id="title" name="title" value="<?= $value('title') ?>" required></div>
    <div class="col-md-2"><label class="form-label" for="units">Units</label><input class="form-control" type="number" min="1" max="6" id="units" name="units" value="<?= $value('units', 3) ?>" required></div>
    <div class="col-md-2"><label class="form-label" for="lab_units">Lab units</label><input class="form-control" type="number" min="0" max="6" id="lab_units" name="lab_units" value="<?= $value('lab_units', 0) ?>" required></div>
    <div class="col-md-6"><label class="form-label" for="prerequisites">Prerequisites (Cmd/Ctrl-click for several)</label>
        <select class="form-select" multiple size="8" id="prerequisites" name="prerequisites[]">
            <?php foreach ($others as $o): ?><option value="<?= $o['id'] ?>" <?= in_array((int) $o['id'], $selected, true) ? 'selected' : '' ?>><?= esc($o['code'] . ' - ' . $o['title']) ?></option><?php endforeach ?>
        </select></div>
</div>
<div class="mt-3"><button class="btn btn-primary">Save</button></div>
<?= form_close() ?>
<?= $this->endSection() ?>
