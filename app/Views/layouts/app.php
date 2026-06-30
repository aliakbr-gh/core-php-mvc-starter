<?php $user = current_user(); ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($title ?? 'App') . ' - ' . config('app.name')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f6f7fb; }
        .auth-shell { max-width: 480px; margin: 6vh auto; }
        .app-shell { max-width: 960px; margin: 32px auto; }
        .card { border-radius: 8px; border: 1px solid #e5e7eb; box-shadow: 0 8px 24px rgba(15, 23, 42, .06); }
        .toast-container { z-index: 1080; }
    </style>
</head>
<body>
<?php if ($user): ?>
    <nav class="navbar navbar-expand-lg bg-white border-bottom">
        <div class="container">
            <a class="navbar-brand fw-semibold" href="<?= base_url('/') ?>"><?= e(config('app.name')) ?></a>
            <div class="d-flex align-items-center gap-3">
                <span class="text-muted small"><?= e($user['full_name']) ?> (<?= e($user['role']) ?>)</span>
                <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('/change-password') ?>">Change Password</a>
                <a class="btn btn-sm btn-dark" href="<?= base_url('/logout') ?>">Logout</a>
            </div>
        </div>
    </nav>
<?php endif; ?>

<main class="<?= $user ? 'app-shell' : 'auth-shell' ?>">
    <?php require $viewFile; ?>
</main>

<div class="toast-container position-fixed top-0 end-0 p-3">
    <?php foreach (flashes() as $flash): ?>
        <div class="toast align-items-center text-bg-<?= e($flash['type']) ?> border-0 mb-2" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body"><?= e($flash['message']) ?></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.querySelectorAll('.toast').forEach(function (toast) {
        new bootstrap.Toast(toast, { delay: 4500 }).show();
    });
</script>
</body>
</html>
