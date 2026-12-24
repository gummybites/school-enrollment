<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Fees<?= $this->endSection() ?>
<?= $this->section('content') ?>
<h1 class="h3">Fees</h1>
<p class="text-secondary"><?= esc($term['name']) ?>. Changes affect new assessments only.</p>
<div class="row g-3">
    <div class="col-lg-7">
        <?= form_open('fees', ['class' => 'card card-body']) ?>
            <table class="table align-middle">
                <thead><tr><th>Fee</th><th>Charged</th><th>Amount (₱)</th></tr></thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr><td><?= esc($item['name']) ?></td><td><?= esc(str_replace('_', ' ', $item['basis'])) ?></td>
                        <td><input class="form-control" name="amount[<?= $item['id'] ?>]" value="<?= esc($item['amount']) ?>" inputmode="decimal" aria-label="Amount for <?= esc($item['name'], 'attr') ?>"></td></tr>
                <?php endforeach ?>
                    <tr>
                        <td><input class="form-control" name="new_name" placeholder="New fee (optional)" aria-label="New fee name"></td>
                        <td><select class="form-select" name="new_basis" aria-label="New fee basis"><option value="fixed">fixed</option><option value="per_unit">per unit</option><option value="per_lab_unit">per lab unit</option></select></td>
                        <td><input class="form-control" name="new_amount" inputmode="decimal" aria-label="New fee amount"></td>
                    </tr>
                </tbody>
            </table>
            <div><button class="btn btn-primary">Save fees</button></div>
        <?= form_close() ?>
    </div>
    <div class="col-lg-5"><div class="card"><div class="card-header">Payment plans</div>
        <table class="table mb-0"><thead><tr><th>Plan</th><th>Down</th><th>Installments</th><th>Tuition discount</th></tr></thead><tbody>
        <?php foreach ($plans as $p): ?><tr><td><?= esc($p['name']) ?></td><td><?= esc($p['down_percent']) ?>%</td><td><?= esc($p['installment_count']) ?></td><td><?= esc($p['discount_percent']) ?>%</td></tr><?php endforeach ?>
        </tbody></table>
    </div></div>
</div>
<?= $this->endSection() ?>
