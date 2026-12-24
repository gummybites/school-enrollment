<?php foreach ($students as $s): ?>
<tr>
    <td><a href="<?= site_url('students/' . $s['id']) ?>"><?= esc($s['student_no']) ?></a></td>
    <td><?= esc(student_name($s)) ?></td>
    <td><?= esc($s['program']) ?></td>
    <td><?= esc($s['year_level']) ?></td>
    <td><?= esc($s['status']) ?></td>
</tr>
<?php endforeach ?>
<?php if ($students === []): ?><tr><td colspan="5" class="text-secondary">No matching students.</td></tr><?php endif ?>
