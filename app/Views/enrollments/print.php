<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registration form <?= esc($enrollment['student_no']) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app.css') ?>">
</head>
<body class="registration">
<div class="container py-3">
    <div class="d-print-none d-flex justify-content-between mb-3">
        <a href="<?= site_url('enrollments/' . $enrollment['id']) ?>">Back</a>
        <button type="button" class="btn btn-primary btn-sm" id="print">Print</button>
    </div>
    <header class="text-center mb-3">
        <h1 class="h4 mb-0">Northfield College</h1>
        <div class="small text-secondary">A fictional school for demonstration</div>
        <h2 class="h5 mt-2">Certificate of Registration</h2>
        <div><?= esc($enrollment['term_name']) ?></div>
    </header>
    <div class="row mb-2">
        <div class="col-6"><strong>Name:</strong> <?= esc(student_name($enrollment)) ?></div>
        <div class="col-6"><strong>Student no.:</strong> <?= esc($enrollment['student_no']) ?></div>
        <div class="col-6"><strong>Program / year:</strong> <?= esc($enrollment['program']) ?> <?= esc($enrollment['year_level']) ?></div>
        <div class="col-6"><strong>Assessed:</strong> <?= esc(substr($assessment['assessed_at'], 0, 10)) ?></div>
    </div>
    <table class="table table-sm table-bordered">
        <thead><tr><th>Code</th><th>Subject</th><th>Section</th><th>Schedule</th><th>Room</th><th>Instructor</th><th>Units</th></tr></thead>
        <tbody>
        <?php foreach ($load as $row): ?>
            <tr><td><?= esc($row['code']) ?></td><td><?= esc($row['title']) ?></td><td><?= esc($row['section_code']) ?></td><td><?= esc(schedule_text($row)) ?></td><td><?= esc($row['room']) ?></td><td><?= esc($row['instructor']) ?></td><td><?= $row['units'] ?></td></tr>
        <?php endforeach ?>
        <tr class="fw-bold"><td colspan="6" class="text-end">Total units</td><td><?= esc($assessment['total_units']) ?></td></tr>
        </tbody>
    </table>
    <h3 class="h6">Assessment and payment schedule (<?= esc($assessment['plan_name']) ?>)</h3>
    <div class="row">
        <div class="col-6"><table class="table table-sm"><tbody>
            <?php foreach ($lines as $line): ?><tr><td><?= esc($line['label']) ?></td><td class="text-end"><?= peso($line['amount']) ?></td></tr><?php endforeach ?>
            <tr class="fw-bold"><td>Total</td><td class="text-end"><?= peso($assessment['total']) ?></td></tr>
        </tbody></table></div>
        <div class="col-6"><table class="table table-sm">
            <thead><tr><th>Payment</th><th>Due</th><th class="text-end">Amount</th></tr></thead>
            <tbody><?php foreach ($installments as $row): ?><tr><td><?= esc($row['label']) ?></td><td><?= esc($row['due_date']) ?></td><td class="text-end"><?= peso($row['amount']) ?></td></tr><?php endforeach ?></tbody>
        </table></div>
    </div>
    <div class="row mt-5 text-center">
        <div class="col-6"><div class="signature">Student signature</div></div>
        <div class="col-6"><div class="signature">Registrar</div></div>
    </div>
</div>
<script src="<?= base_url('assets/jquery.min.js') ?>"></script>
<script src="<?= base_url('assets/app.js') ?>"></script>
</body>
</html>
