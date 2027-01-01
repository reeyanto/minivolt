<?php

namespace App\Controllers\Admin;

use App\Models\User;
use MiniMvc\Cores\Controller;
use MiniMvc\Cores\Request;

class ProfileController extends Controller {
    private function currentUser(): ?array {
        $id = $_SESSION['hcms_user_id'] ?? null;
        return $id ? User::find((int) $id) : null;
    }

    public function show() {
        $user = $this->currentUser();
        if (!$user) $this->redirect('/admin/login');

        $this->view('admin/profile', [
            'profileUser' => $user,
            'role' => \App\Models\Role::find((int) $user['role_id']),
            'errors' => $this->getFlash('errors', []),
            'old' => $this->getFlash('old', []),
        ]);
    }

    public function update(Request $request) {
        $user = $this->currentUser();
        if (!$user) $this->redirect('/admin/login');

        $name = trim((string) $request->input('name'));
        $newPassword = (string) $request->input('new_password');
        $currentPassword = (string) $request->input('current_password');
        $confirmation = (string) $request->input('password_confirmation');
        $changePassword = $newPassword !== '';

        // Rule adaptif via core validate() (minimvc v1.5.0): form profil
        // (tanpa new_password) wajib mengisi name; form ganti password
        // tidak membawa name, jadi rule name dilewati.
        $rules = ['new_password' => 'nullable|min:8'];
        if (!$changePassword) $rules['name'] = 'required';
        $request->validate($rules);

        $errors = [];
        if (!$changePassword && $name === '') {
            $errors['name'][] = 'Name is required.';
        }
        if ($changePassword) {
            if (!password_verify($currentPassword, $user['password_hash'])) {
                $errors['current_password'][] = 'Current password is incorrect.';
            }
            if ($confirmation !== '' && $confirmation !== $newPassword) {
                $errors['password_confirmation'][] = 'Password confirmation does not match.';
            }
        }

        if ($errors) {
            $request->flash('errors', $errors);
            if ($name !== '') $request->flash('old', ['name' => $name]);  // jangan timpa nama tersimpan dengan string kosong
            $this->redirect('/admin/profile');
        }

        $update = [];
        if (!$changePassword || $name !== '') $update['name'] = $name;
        if ($changePassword) $update['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
        User::updateRecord($user['id'], $update);

        if (session_status() === PHP_SESSION_NONE) session_start();
        if (isset($update['name'])) $_SESSION['hcms_admin']['name'] = $name;
        $request->flash('success', $changePassword ? 'Password updated.' : 'Profile updated.');

        $this->redirect('/admin/profile');
    }
}
