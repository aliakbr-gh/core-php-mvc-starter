<div class="card">
    <div class="card-body p-4">
        <h1 class="h4 mb-1">Login</h1>
        <p class="text-muted mb-4">Access your account.</p>

        <form method="post" action="<?= base_url('/login') ?>">
            <?= Csrf::field() ?>
            <div class="mb-3">
                <label class="form-label" for="username">Username</label>
                <input class="form-control" id="username" name="username" value="<?= old('username') ?>" required>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password">Password</label>
                <input class="form-control" id="password" name="password" type="password" required>
            </div>
            <button class="btn btn-dark w-100" type="submit">Login</button>
        </form>

        <p class="text-center mt-3 mb-0">
            Need an account? <a href="<?= base_url('/register') ?>">Register</a>
        </p>
    </div>
</div>
