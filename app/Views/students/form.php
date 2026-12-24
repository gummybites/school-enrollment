<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= $student ? 'Edit student' : 'New student' ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<h1 class="h3"><?= $student ? 'Edit ' . esc($student['student_no']) : 'New student' ?></h1>
<?php $value = static fn (string $key, $default = '') => esc(old($key, $student[$key] ?? $default)); ?>
<?= form_open($student ? 'students/' . $student['id'] : 'students', ['class' => 'card card-body']) ?>
<div class="row g-3">
    <?php foreach (['last_name' => 'Last name', 'first_name' => 'First name', 'middle_name' => 'Middle name'] as $key => $label): ?>
        <div class="col-md-4"><label class="form-label" for="<?= $key ?>"><?= $label ?></label><input class="form-control" id="<?= $key ?>" name="<?= $key ?>" value="<?= $value($key) ?>" <?= $key === 'middle_name' ? '' : 'required' ?>></div>
    <?php endforeach ?>
    <div class="col-md-4"><label class="form-label" for="birth_date">Birth date</label><input class="form-control" type="date" id="birth_date" name="birth_date" value="<?= $value('birth_date') ?>" required></div>
    <div class="col-md-2"><label class="form-label" for="sex">Sex</label><select class="form-select" id="sex" name="sex">
        <?php foreach (['F' => 'Female', 'M' => 'Male'] as $k => $label): ?><option value="<?= $k ?>" <?= $value('sex') === $k ? 'selected' : '' ?>><?= $label ?></option><?php endforeach ?>
    </select></div>
    <div class="col-md-4"><label class="form-label" for="program_id">Program</label><select class="form-select" id="program_id" name="program_id">
        <?php foreach ($programs as $p): ?><option value="<?= $p['id'] ?>" <?= $value('program_id') == $p['id'] ? 'selected' : '' ?>><?= esc($p['code'] . ' - ' . $p['name']) ?></option><?php endforeach ?>
    </select></div>
    <div class="col-md-2"><label class="form-label" for="year_level">Year level</label><input class="form-control" type="number" min="1" max="5" id="year_level" name="year_level" value="<?= $value('year_level', 1) ?>" required></div>
    <div class="col-md-4"><label class="form-label" for="email">Email</label><input class="form-control" type="email" id="email" name="email" value="<?= $value('email') ?>"></div>
    <div class="col-md-3"><label class="form-label" for="contact_no">Contact no.</label><input class="form-control" id="contact_no" name="contact_no" value="<?= $value('contact_no') ?>"></div>
    <div class="col-md-5"><label class="form-label" for="address">Address</label><input class="form-control" id="address" name="address" value="<?= $value('address') ?>"></div>
    <?php if (has_role('admin')): ?>
        <div class="col-md-3"><label class="form-label" for="scholarship_percent">Scholarship (% of tuition)</label><input class="form-control" type="number" min="0" max="100" id="scholarship_percent" name="scholarship_percent" value="<?= $value('scholarship_percent', 0) ?>"></div>
    <?php endif ?>
    <div class="col-md-3"><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status">
        <?php foreach (['active', 'inactive'] as $k): ?><option <?= $value('status', 'active') === $k ? 'selected' : '' ?>><?= $k ?></option><?php endforeach ?>
    </select></div>
</div>
<div class="mt-3"><button class="btn btn-primary">Save</button></div>
<?= form_close() ?>
<?= $this->endSection() ?>
