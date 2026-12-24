<table class="table table-sm">
    <tbody>
    <?php foreach ($fees['lines'] as $line): ?><tr><td><?= esc($line['label']) ?></td><td class="text-end"><?= peso($line['amount']) ?></td></tr><?php endforeach ?>
    <tr class="fw-bold"><td>Total</td><td class="text-end"><?= peso($fees['total']) ?></td></tr>
    </tbody>
</table>
<table class="table table-sm">
    <thead><tr><th>Payment</th><th>Due</th><th class="text-end">Amount</th></tr></thead>
    <tbody>
    <?php foreach ($fees['schedule'] as $row): ?><tr><td><?= esc($row['label']) ?></td><td><?= esc($row['due_date']) ?></td><td class="text-end"><?= peso($row['amount']) ?></td></tr><?php endforeach ?>
    </tbody>
</table>
