<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\UserModel;
use App\Services\Validator;

final class AuthController
{
    private UserModel $users;

    public function __construct()
    {
        $this->users = new UserModel(db());
    }

    public function login(): void
    {
        if (current_user()) {
            redirect('?route=dashboard');
        }
        render('auth/login', ['title' => 'Sign in', 'old' => []]);
    }

    public function authenticate(): void
    {
        $identity = trim((string) ($_POST['identity'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $user = $this->users->authenticate($identity);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            render('auth/login', [
                'title' => 'Sign in',
                'old' => ['identity' => $identity],
                'error' => 'The username/email or password was not recognised.',
            ]);
            return;
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'user_id' => (int) $user['user_id'],
            'username' => $user['username'],
            'role' => $user['role'],
        ];
        flash('success', 'Welcome back, ' . $user['username'] . '.');
        redirect('?route=dashboard');
    }

    public function register(): void
    {
        if (current_user()) {
            redirect('?route=dashboard');
        }
        render('auth/register', ['title' => 'Create account', 'old' => []]);
    }

    public function storeRegistration(): void
    {
        $input = $_POST;
        $input['role'] = 'client';
        [$values, $errors] = Validator::entity('users', $input);
        if ($this->users->usernameOrEmailTaken($values['username'] ?? '', $values['email'] ?? '')) {
            $errors['username'] = 'That username or email address is already registered.';
        }

        if ($errors) {
            render('auth/register', [
                'title' => 'Create account',
                'old' => $input,
                'errors' => $errors,
            ]);
            return;
        }

        $this->users->save([
            'username' => $values['username'],
            'email' => $values['email'],
            'password' => $values['password'],
            'role' => 'client',
        ]);
        flash('success', 'Your account is ready. Sign in to continue.');
        redirect('?route=login');
    }

    public function account(): void
    {
        $user = require_login();
        $account = $this->users->find((int) $user['user_id']);
        render('auth/account', [
            'title' => 'My account',
            'user' => $user,
            'account' => $account,
            'old' => $account ?? [],
            'errors' => [],
        ]);
    }

    public function updateAccount(): void
    {
        $user = require_login();
        $id = (int) $user['user_id'];
        $input = $_POST;
        $input['role'] = $user['role'];
        [$values, $errors] = Validator::entity('users', $input, true);

        if ($this->users->usernameOrEmailTaken($values['username'] ?? '', $values['email'] ?? '', $id)) {
            $errors['username'] = 'That username or email address is already in use.';
        }
        if (($values['password'] ?? '') !== '') {
            $passwordHash = $this->users->passwordHash($id);
            if (!$passwordHash || !password_verify((string) ($input['current_password'] ?? ''), $passwordHash)) {
                $errors['current_password'] = 'Enter your current password to set a new password.';
            }
        }

        if ($errors) {
            render('auth/account', [
                'title' => 'My account',
                'user' => $user,
                'account' => $this->users->find($id),
                'old' => $input,
                'errors' => $errors,
            ]);
            return;
        }

        $this->users->updateLoginInfo($id, $values);
        $_SESSION['user']['username'] = $values['username'];
        flash('success', 'Your login information has been updated.');
        redirect('?route=account');
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        redirect('?route=login');
    }
}
