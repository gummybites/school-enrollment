<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= esc(student_name($student)) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $staff = has_role('admin', 'registrar'); ?>
<div class="d-flex justify-content-between align-items-start mb-3">
    <div>
        <h1 class="h3 mb-0"><?= esc(student_name($student)) ?></h1>
        <div class="text-secondary"><?= esc($student['student_no']) ?> · <?= esc($student['program']) ?> year <?= esc($student['year_level']) ?> · <?= esc($student['status']) ?></div>
    </div>
    <?php if ($staff): ?><a class="btn btn-outline-primary" href="<?= site_url('students/' . $student['id'] . '/edit') ?>">Edit</a><?php endif ?>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card mb-3"><div class="card-header">Profile</div><div class="card-body">
            <dl class="row mb-0">
                <?php foreach ([
                    'Program' => $student['program_name'], 'Birth date' => $student['birth_date'], 'Sex' => $student['sex'],
                    'Email' => $student['email'], 'Contact' => $student['contact_no'], 'Address' => $student['address'],
                    'Scholarship' => $student['scholarship_percent'] . '% of tuition',
                ] as $label => $text): ?>
                    <dt class="col-4"><?= $label ?></dt><dd class="col-8"><?= esc($text) ?></dd>
                <?php endforeach ?>
            </dl>
        </div></div>
        <div class="card"><div class="card-header">Enrollments</div>
            <ul class="list-group list-group-flush">
                <?php foreach ($enrollments as $e): ?>
                    <li class="list-group-item d-flex justify-content-between"><a href="<?= site_url('enrollments/' . $e['id']) ?>"><?= esc($e['term_name']) ?></a><span><?= esc($e['status']) ?></span></li>
                <?php endforeach ?>
                <?php if ($enrollments === []): ?><li class="list-group-item text-secondary">None yet.</li><?php endif ?>
            </ul>
            <?php if ($student['status'] === 'active'): ?>
                <div class="card-body"><?= form_open('students/' . $student['id'] . '/enroll') ?><button class="btn btn-primary">Enroll for <?= esc($term['name']) ?></button><?= form_close() ?></div>
            <?php endif ?>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card"><div class="card-header">Academic history</div>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th>Term</th><th>Subject</th><th>Title</th><th>Grade</th><th>Remarks</th></tr></thead>
                <tbody>
                <?php foreach ($grades as $g): ?>
                    <tr><td><?= esc($g['term_code']) ?></td><td><?= esc($g['code']) ?></td><td><?= esc($g['title']) ?></td><td><?= esc($g['grade']) ?></td><td><?= esc($g['remarks']) ?></td></tr>
                <?php endforeach ?>
                <?php if ($grades === []): ?><tr><td colspan="5" class="text-secondary">No grades recorded.</td></tr><?php endif ?>
                </tbody>
            </table></div>
            <?php if ($staff): ?>
                <div class="card-body border-top">
                    <?= form_open('students/' . $student['id'] . '/grades', ['class' => 'row g-2']) ?>
                        <div class="col-sm-3"><select class="form-select form-select-sm" name="term_id" aria-label="Term"><?php foreach ($terms as $t): ?><option value="<?= $t['id'] ?>" <?= $t['is_active'] ? '' : 'selected' ?>><?= esc($t['code']) ?></option><?php endforeach ?></select></div>
                        <div class="col-sm-3"><select class="form-select form-select-sm" name="subject_id" aria-label="Subject"><?php foreach ($subjects as $s): ?><option value="<?= $s['id'] ?>"><?= esc($s['code']) ?></option><?php endforeach ?></select></div>
                        <div class="col-sm-2"><input class="form-control form-control-sm" name="grade" placeholder="Grade" aria-label="Grade"></div>
                        <div class="col-sm-2"><select class="form-select form-select-sm" name="remarks" aria-label="Remarks"><option>passed</option><option>failed</option><option>incomplete</option></select></div>
                        <div class="col-sm-2"><button class="btn btn-sm btn-outline-primary w-100">Record</button></div>
                    <?= form_close() ?>
                </div>
            <?php endif ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
