<?php

namespace App\Controllers\Admin;

use App\Models\Role;
use App\Models\User;
use MiniMvc\Cores\Controller;
use MiniMvc\Cores\Request;
use MiniMvc\Cores\Database;

class UserController extends Controller {
    public function index() {
        $users = User::query()->orderBy('id')->get();
        foreach ($users as &$u) {
            $role = Role::find($u['role_id']);
            $u['role_name'] = $role['name'] ?? '-';
            $u['is_admin'] = $role !== null && (int) $role['is_admin'] === 1;
        }
        unset($u);

        $this->view('admin/users/index', [
            'users' => $users,
            'currentUserId' => (int) ($_SESSION['hcms_user_id'] ?? 0),
        ]);
    }

    public function create() {
        $this->view('admin/users/form', [
            'editUser' => null,
            'roles' => Role::all(),
            'errors' => $this->getFlash('errors', []),
            'old' => $this->getFlash('old', []),
        ]);
    }

    public function store(Request $request) {
        // Validasi via core validate() (minimvc v1.5.0): gagal = flash errors + redirect otomatis.
        $request->validate([
            'name'     => 'required',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|min:8',
            'role_id'  => 'required|exists:roles,id',
        ]);

        User::create([
            'name' => trim((string) $request->input('name')),
            'email' => trim((string) $request->input('email')),
            'password_hash' => password_hash((string) $request->input('password'), PASSWORD_DEFAULT),
            'role_id' => (int) $request->input('role_id'),
        ]);

        $request->flash('success', 'User created.');
        $this->redirect('/admin/users');
    }

    public function edit($id) {
        $editUser = User::find($id);
        if (!$editUser) $this->redirect('/admin/users');

        $this->view('admin/users/form', [
            'editUser' => $editUser,
            'roles' => Role::all(),
            'errors' => $this->getFlash('errors', []),
            'old' => $this->getFlash('old', []),
        ]);
    }

    public function update(Request $request, $id) {
        $editUser = User::find($id);
        if (!$editUser) $this->redirect('/admin/users');

        $request->validate([
            'name'     => 'required',
            'email'    => 'required|email|unique:users,email,' . $id,
            'password' => 'nullable|min:8',
            'role_id'  => 'required|exists:roles,id',
        ]);

        $update = [
            'name' => trim((string) $request->input('name')),
            'email' => trim((string) $request->input('email')),
            'role_id' => (int) $request->input('role_id'),
        ];
        $password = (string) $request->input('password');
        if ($password !== '') {
            $update['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }
        $request->flash('success', 'User updated.');
        User::updateRecord($id, $update);

        $this->redirect('/admin/users');
    }

    public function destroy($id) {
        if ((int) $id === (int) ($_SESSION['hcms_user_id'] ?? 0)) {
            $this->redirect('/admin/users');
        }
        $this->flash('success', 'User deleted.');
        User::destroy($id);
        $this->redirect('/admin/users');
    }

}