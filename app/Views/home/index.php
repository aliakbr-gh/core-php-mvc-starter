<div class="card">
    <div class="card-body p-4">
        <h1 class="h4">Dashboard</h1>
        <p class="mb-0 text-muted">
            You are logged in as <?= e(current_user()['username']) ?> with the <?= e(current_user()['role']) ?> role.
        </p>
    </div>
</div>
