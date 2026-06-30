<div class="card">
    <div class="card-body p-4">
        <h1 class="h4 mb-1">Create Account</h1>
        <p class="text-muted mb-4">Register a new user.</p>

        <form method="post" action="<?= base_url('/register') ?>">
            <?= Csrf::field() ?>
            <div class="mb-3">
                <label class="form-label" for="full_name">Full Name</label>
                <input class="form-control" id="full_name" name="full_name" value="<?= old('full_name') ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="username">Username</label>
                <input class="form-control" id="username" name="username" value="<?= old('username') ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Password</label>
                <input class="form-control" id="password" name="password" type="password" minlength="<?= e(config('auth.password_min_length')) ?>" required>
            </div>
            <div class="mb-4">
                <label class="form-label" for="role">Role</label>
                <select class="form-select" id="role" name="role">
                    <?php foreach (config('auth.roles') as $role): ?>
                        <option value="<?= e($role) ?>" <?= old('role', config('auth.default_role')) === $role ? 'selected' : '' ?>><?= e(ucfirst($role)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-dark w-100" type="submit">Register</button>
        </form>

        <p class="text-center mt-3 mb-0">
            Already have an account? <a href="<?= base_url('/login') ?>">Login</a>
        </p>
    </div>
</div>
