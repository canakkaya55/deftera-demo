<form class="d-flex gap-2" method="get">
    <input type="hidden" name="r" value="<?= e($_GET['r'] ?? '') ?>">
    <select name="year" class="form-select" onchange="this.form.submit()">
        <?php for ($y = (int)date('Y'); $y >= (int)date('Y') - 5; $y--): ?><option value="<?= $y ?>" <?= selected($year, $y) ?>><?= $y ?></option><?php endfor; ?>
    </select>
    <?php if (!empty($csv)): ?><a href="<?= e(url($_GET['r'] ?? '', ['year' => $year, 'export' => 'csv'])) ?>" class="btn btn-outline-secondary text-nowrap"><i class="bi bi-filetype-csv"></i> Excel</a><?php endif; ?>
    <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i></button>
</form>
