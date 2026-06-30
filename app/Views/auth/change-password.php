<div class="card">
    <div class="card-body p-4">
        <h1 class="h4 mb-4">Change Password</h1>

        <form method="post" action="<?= base_url('/change-password') ?>">
            <?= Csrf::field() ?>
            <div class="mb-3">
                <label class="form-label" for="current_password">Current Password</label>
                <input class="form-control" id="current_password" name="current_password" type="password" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="new_password">New Password</label>
                <input class="form-control" id="new_password" name="new_password" type="password" minlength="<?= e(config('auth.password_min_length')) ?>" required>
            </div>
            <div class="mb-4">
                <label class="form-label" for="confirm_password">Confirm New Password</label>
                <input class="form-control" id="confirm_password" name="confirm_password" type="password" required>
            </div>
            <button class="btn btn-dark" type="submit">Update Password</button>
            <a class="btn btn-link" href="<?= base_url('/') ?>">Back</a>
        </form>
    </div>
</div>
