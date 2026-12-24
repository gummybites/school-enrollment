<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Enrollment<?= $this->endSection() ?>
<?= $this->section('content') ?>
<h1 class="h3 mb-0"><?= esc(student_name($enrollment)) ?></h1>
<p class="text-secondary">
    <a href="<?= site_url('students/' . $enrollment['student_id']) ?>"><?= esc($enrollment['student_no']) ?></a>
    · <?= esc($enrollment['program']) ?> year <?= esc($enrollment['year_level']) ?> · <?= esc($enrollment['term_name']) ?>
</p>
<div id="builder"><?= view('enrollments/_builder') ?></div>
<?= $this->endSection() ?>
