<?php

namespace App\Controllers\Admin;

use App\Models\User;
use MiniMvc\Cores\Controller;
use MiniMvc\Cores\Request;

class AuthController extends Controller {
    private function config(): array {
        return require __DIR__ . '/../../config/cms.php';
    }

    public function showLogin() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        // Redirect hanya bila session valid DAN user-nya masih ada di DB
        // (cookie basi ke user yang sudah terhapus tidak boleh memicu loop login).
        $existing = !empty($_SESSION['hcms_user_id'])
            ? User::find((int) $_SESSION['hcms_user_id'])
            : null;
        if ($existing !== null) {
            $this->redirect('/admin/collections');
        }
        // Session basi: bersihkan agar tidak mengganggu halaman lain.
        if (!empty($_SESSION['hcms_user_id'])) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        $this->view('auth/login', [
            'errors' => (new Request())->getFlash('errors', []),
        ]);
    }

    public function login(Request $request) {
        $email = trim((string) $request->input('email'));
        $password = (string) $request->input('password');

        $user = User::findByEmail($email);

        // Bootstrap: user pertama diambil dari config .env bila tabel masih kosong.
        if ($user === null && count(User::all()) === 0) {
            $config = $this->config();
            if (hash_equals($config['admin']['email'], $email)) {
                $adminRole = \App\Models\Role::bySlug('admin');
                $hash = $config['admin']['hash'] !== ''
                    ? $config['admin']['hash']
                    : password_hash($config['admin']['password'], PASSWORD_DEFAULT);
                $id = User::create([
                    'name' => $config['admin']['name'],
                    'email' => $email,
                    'password_hash' => $hash,
                    'role_id' => $adminRole['id'] ?? 1,
                ]);
                $user = User::find($id);
            }
        }

        $ok = $user !== null && password_verify($password, $user['password_hash']);

        if (!$ok) {
            $request->flash('errors', ['login' => ['Wrong email or password.']]);
            $this->redirect('/admin/login');
        }

        if (session_status() === PHP_SESSION_NONE) session_start();
        session_regenerate_id(true);
        $_SESSION['hcms_user_id'] = (int) $user['id'];
        $_SESSION['hcms_admin'] = ['name' => $user['name'], 'email' => $user['email']];
        $this->redirect('/admin/collections');
    }

    public function logout() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION = [];
        session_destroy();
        $this->redirect('/admin/login');
    }
}
