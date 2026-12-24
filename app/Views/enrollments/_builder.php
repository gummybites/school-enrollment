<?php
$id     = $enrollment['id'];
$draft  = $enrollment['status'] === 'draft';
$staff  = has_role('admin', 'registrar');
$units  = array_sum(array_column($load, 'units'));
?>
<div class="row g-3">
<div class="col-lg-7">
    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between"><span>Subject load</span><span><?= $units ?> of <?= \App\Libraries\EnrollmentRules::MAX_UNITS ?> units</span></div>
        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead><tr><th>Section</th><th>Title</th><th>Schedule</th><th>Units</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($load as $row): ?>
                <tr>
                    <td><?= esc($row['code']) ?>-<?= esc($row['section_code']) ?></td>
                    <td><?= esc($row['title']) ?></td>
                    <td class="text-nowrap"><?= esc(schedule_text($row)) ?></td>
                    <td><?= $row['units'] ?></td>
                    <td class="text-end"><?php if ($draft): ?><button type="button" class="btn btn-sm btn-outline-danger js-section" data-url="<?= site_url("enrollments/{$id}/remove") ?>" data-section="<?= $row['section_id'] ?>">Remove</button><?php endif ?></td>
                </tr>
            <?php endforeach ?>
            <?php if ($load === []): ?><tr><td colspan="5" class="text-secondary">No subjects yet.</td></tr><?php endif ?>
            </tbody>
        </table></div>
    </div>

    <?php if ($draft): ?>
    <div class="card">
        <div class="card-header">Open sections</div>
        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead><tr><th>Section</th><th>Title</th><th>Schedule</th><th>Seats left</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($offerings as $s): ?>
                <tr class="<?= $s['reason'] ? 'text-secondary' : '' ?>">
                    <td><?= esc($s['subject_code']) ?>-<?= esc($s['code']) ?></td>
                    <td><?= esc($s['title']) ?> (<?= esc($s['units']) ?>u)
                        <?php if ($s['reason']): ?><div class="small text-danger-emphasis"><?= esc($s['reason']) ?></div><?php endif ?></td>
                    <td class="text-nowrap"><?= esc(schedule_text($s)) ?></td>
                    <td><?= max(0, $s['capacity'] - $s['enrolled_count']) ?> / <?= esc($s['capacity']) ?></td>
                    <td class="text-end"><button type="button" class="btn btn-sm btn-primary js-section" data-url="<?= site_url("enrollments/{$id}/add") ?>" data-section="<?= $s['id'] ?>" <?= $s['reason'] ? 'disabled' : '' ?>>Add</button></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table></div>
    </div>
    <?php endif ?>
</div>

<div class="col-lg-5">
    <?php if ($draft): ?>
        <div class="card"><div class="card-header">Assessment preview</div><div class="card-body">
            <?php if ($fees === null): ?>
                <p class="text-secondary mb-0">Add a subject to see the fees.</p>
            <?php else: ?>
                <?= form_open("enrollments/{$id}/finalize") ?>
                    <label class="form-label" for="plan_id">Payment plan</label>
                    <select class="form-select mb-3" name="plan_id" id="plan_id" data-preview="<?= site_url("enrollments/{$id}/preview") ?>">
                        <?php foreach ($plans as $plan): ?><option value="<?= $plan['id'] ?>"><?= esc($plan['name']) ?></option><?php endforeach ?>
                    </select>
                    <div id="fees"><?= view('enrollments/_fees') ?></div>
                    <button class="btn btn-success w-100">Confirm and assess</button>
                <?= form_close() ?>
            <?php endif ?>
        </div></div>
    <?php elseif ($assessment !== null): ?>
        <div class="card mb-3"><div class="card-header">Assessment (<?= esc($assessment['plan_name']) ?>)</div><div class="card-body">
            <?= view('enrollments/_assessment') ?>
            <a class="btn btn-primary w-100" href="<?= site_url("enrollments/{$id}/print") ?>">Registration form</a>
        </div></div>
    <?php endif ?>

    <?php if ($staff && $enrollment['status'] !== 'cancelled'): ?>
        <div class="d-flex gap-2 mt-3">
            <?php if ($enrollment['status'] === 'assessed'): ?>
                <?= form_open("enrollments/{$id}/reopen") ?><button class="btn btn-outline-secondary">Reopen</button><?= form_close() ?>
            <?php endif ?>
            <?= form_open("enrollments/{$id}/cancel", ['data-confirm' => 'Cancel this enrollment and release its seats?']) ?><button class="btn btn-outline-danger">Cancel enrollment</button><?= form_close() ?>
        </div>
    <?php endif ?>
</div>
</div>
