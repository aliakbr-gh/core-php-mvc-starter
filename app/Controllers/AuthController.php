<?php

class AuthController extends Controller
{
    public function showRegister(): void
    {
        guest_required();
        $this->view('auth/register', ['title' => 'Register']);
    }

    public function register(): void
    {
        guest_required();
        Csrf::verify();

        $fullName = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $role = $_POST['role'] ?? config('auth.default_role', 'user');
        $identity = $username ?: request_ip();

        if ($this->isLimited('register', $identity, '/register')) {
            return;
        }

        if ($fullName === '' || $username === '' || $password === '') {
            RateLimiter::hit('register', $identity);
            flash('danger', 'All fields are required.');
            back_with_input($_POST, '/register');
        }

        if (strlen($password) < config('auth.password_min_length', 8)) {
            RateLimiter::hit('register', $identity);
            flash('danger', 'Password must be at least ' . config('auth.password_min_length', 8) . ' characters.');
            back_with_input($_POST, '/register');
        }

        if (!in_array($role, config('auth.roles', ['user']), true)) {
            $role = config('auth.default_role', 'user');
        }

        if (User::findByUsername($username)) {
            RateLimiter::hit('register', $identity);
            flash('danger', 'Username already exists.');
            back_with_input($_POST, '/register');
        }

        $id = User::create([
            'full_name' => $fullName,
            'username' => $username,
            'password' => $password,
            'role' => $role,
        ]);

        RateLimiter::clear('register', $identity);
        Logger::info('User registered', ['registered_user_id' => $id, 'username' => $username, 'role' => $role]);
        clear_old_input();
        flash('success', 'Account created successfully. Please login.');
        redirect('/login');
    }

    public function showLogin(): void
    {
        guest_required();
        $this->view('auth/login', ['title' => 'Login']);
    }

    public function login(): void
    {
        guest_required();
        Csrf::verify();

        $username = trim($_POST['username'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $identity = $username ?: request_ip();

        if ($this->isLimited('login', $identity, '/login')) {
            return;
        }

        $user = $username !== '' ? User::findByUsername($username) : null;

        if (!$user || !password_verify($password, $user['password'])) {
            RateLimiter::hit('login', $identity);
            Logger::warning('Failed login attempt', ['username' => $username]);
            flash('danger', 'Invalid username or password.');
            back_with_input(['username' => $username], '/login');
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'full_name' => $user['full_name'],
            'username' => $user['username'],
            'role' => $user['role'],
        ];

        RateLimiter::clear('login', $identity);
        Logger::info('User logged in', ['user_id' => $user['id'], 'username' => $user['username']]);
        clear_old_input();
        flash('success', 'Welcome back, ' . $user['full_name'] . '.');
        redirect('/');
    }

    public function showChangePassword(): void
    {
        auth_required();
        $this->view('auth/change-password', ['title' => 'Change Password']);
    }

    public function changePassword(): void
    {
        auth_required();
        Csrf::verify();

        $user = User::find((int) current_user()['id']);
        $identity = (string) current_user()['id'];

        if ($this->isLimited('change_password', $identity, '/change-password')) {
            return;
        }

        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if (!$user || !password_verify($currentPassword, $user['password'])) {
            RateLimiter::hit('change_password', $identity);
            Logger::warning('Change password failed: invalid current password', ['user_id' => current_user()['id']]);
            flash('danger', 'Current password is incorrect.');
            redirect('/change-password');
        }

        if (strlen($newPassword) < config('auth.password_min_length', 8)) {
            RateLimiter::hit('change_password', $identity);
            flash('danger', 'New password must be at least ' . config('auth.password_min_length', 8) . ' characters.');
            redirect('/change-password');
        }

        if ($newPassword !== $confirmPassword) {
            RateLimiter::hit('change_password', $identity);
            flash('danger', 'New password confirmation does not match.');
            redirect('/change-password');
        }

        User::updatePassword((int) $user['id'], $newPassword);
        RateLimiter::clear('change_password', $identity);
        Logger::info('Password changed', ['user_id' => $user['id']]);
        flash('success', 'Password changed successfully.');
        redirect('/');
    }

    public function logout(): void
    {
        if (current_user()) {
            Logger::info('User logged out', ['user_id' => current_user()['id']]);
        }

        $_SESSION = [];
        session_destroy();
        session_start();
        flash('success', 'You have been logged out.');
        redirect('/login');
    }

    private function isLimited(string $action, string $identity, string $redirectPath): bool
    {
        $limit = RateLimiter::tooManyAttempts($action, $identity);

        if (!$limit['limited']) {
            return false;
        }

        flash('danger', 'Too many attempts. Please try again after ' . $limit['retry_after'] . ' seconds.');
        Logger::warning('Blocked by rate limiter', ['action' => $action, 'identity' => $identity, 'retry_after' => $limit['retry_after']]);
        redirect($redirectPath);
    }
}
