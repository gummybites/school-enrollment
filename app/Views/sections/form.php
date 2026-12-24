<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Section<?= $this->endSection() ?>
<?= $this->section('content') ?>
<h1 class="h3"><?= $section ? 'Edit section' : 'New section' ?></h1>
<?php
$value = static fn (string $key, $default = '') => esc(old($key, $section[$key] ?? $default));
$days  = (array) old('days', explode(',', $section['days'] ?? ''));
?>
<?= form_open($section ? 'sections/' . $section['id'] : 'sections', ['class' => 'card card-body']) ?>
<div class="row g-3">
    <div class="col-md-6"><label class="form-label" for="subject_id">Subject</label><select class="form-select" id="subject_id" name="subject_id">
        <?php foreach ($subjects as $s): ?><option value="<?= $s['id'] ?>" <?= $value('subject_id') == $s['id'] ? 'selected' : '' ?>><?= esc($s['code'] . ' - ' . $s['title']) ?></option><?php endforeach ?>
    </select></div>
    <div class="col-md-2"><label class="form-label" for="code">Section code</label><input class="form-control" id="code" name="code" value="<?= $value('code') ?>" required></div>
    <div class="col-md-4"><label class="form-label" for="instructor">Instructor</label><input class="form-control" id="instructor" name="instructor" value="<?= $value('instructor') ?>" required></div>
    <div class="col-12">
        <?php foreach (\App\Models\SectionModel::DAYS as $day): ?>
            <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="days[]" id="day-<?= $day ?>" value="<?= $day ?>" <?= in_array($day, $days, true) ? 'checked' : '' ?>><label class="form-check-label" for="day-<?= $day ?>"><?= $day ?></label></div>
        <?php endforeach ?>
    </div>
    <div class="col-md-3"><label class="form-label" for="start_time">Starts</label><input class="form-control" type="time" id="start_time" name="start_time" value="<?= substr($value('start_time'), 0, 5) ?>" required></div>
    <div class="col-md-3"><label class="form-label" for="end_time">Ends</label><input class="form-control" type="time" id="end_time" name="end_time" value="<?= substr($value('end_time'), 0, 5) ?>" required></div>
    <div class="col-md-3"><label class="form-label" for="room">Room</label><input class="form-control" id="room" name="room" value="<?= $value('room') ?>" required></div>
    <div class="col-md-3"><label class="form-label" for="capacity">Capacity</label><input class="form-control" type="number" min="1" max="500" id="capacity" name="capacity" value="<?= $value('capacity', 30) ?>" required></div>
</div>
<div class="mt-3"><button class="btn btn-primary">Save</button></div>
<?= form_close() ?>
<?= $this->endSection() ?>
