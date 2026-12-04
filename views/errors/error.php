<div class="<?= \App\Core\Auth::check() ? '' : 'auth-form' ?>" style="min-height:60vh;display:grid;place-items:center">
    <div class="text-center">
        <div class="display-3 fw-bold text-primary"><?= (int)$code ?></div>
        <h1 class="h4"><?= e($title) ?></h1>
        <?php if ($message): ?><p class="text-muted"><?= e($message) ?></p><?php endif; ?>
        <a href="<?= url('dashboard') ?>" class="btn btn-primary mt-2"><i class="bi bi-house"></i> Ana sayfaya dön</a>
    </div>
</div>
