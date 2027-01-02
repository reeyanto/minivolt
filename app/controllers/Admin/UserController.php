<?php

namespace App\Controllers\Admin;

use App\Models\Role;
use App\Models\User;
use MiniMvc\Cores\Controller;
use MiniMvc\Cores\Request;
use MiniMvc\Cores\Database;

class UserController extends Controller {
    public function index(Request $request) {
        $q = trim((string) $request->input('q', ''));
        $sort = (string) $request->input('sort', 'id');
        $dir = strtolower((string) $request->input('dir', 'asc')) === 'desc' ? 'DESC' : 'ASC';
        $perPage = max(1, min(100, (int) $request->input('per_page', 10)));
        $page = max(1, (int) $request->input('page', 1));

        $query = User::query();
        if ($q !== '') {
            $needle = '%' . mb_strtolower($q) . '%';
            $query->whereRaw('(LOWER(CAST(id AS CHAR)) LIKE ? OR LOWER(name) LIKE ? OR LOWER(email) LIKE ?)', [$needle, $needle, $needle]);
        }

        $whitelist = ['id', 'name', 'email', 'role_id', 'created_at'];
        if (!in_array($sort, $whitelist, true)) $sort = 'id';

        $total = $query->count();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);

        $users = $query->orderBy($sort, $dir)->limit($perPage)->offset(($page - 1) * $perPage)->get();

        // role name per halaman (1 query untuk semua role)
        $roleMap = [];
        foreach (Role::all() as $r) $roleMap[(int) $r['id']] = $r;
        foreach ($users as &$u) {
            $role = $roleMap[(int) $u['role_id']] ?? null;
            $u['role_name'] = $role['name'] ?? '-';
            $u['is_admin'] = $role !== null && (int) $role['is_admin'] === 1;
        }
        unset($u);

        $this->view('admin/users/index', [
            'users' => $users,
            'currentUserId' => (int) ($_SESSION['hcms_user_id'] ?? 0),
            'q' => $q, 'sort' => $sort, 'dir' => strtolower($dir),
            'page' => $page, 'perPage' => $perPage,
            'total' => $total, 'totalPages' => $totalPages,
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