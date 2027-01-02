<?php

namespace App\Controllers\Admin;

use App\Models\Collection;
use App\Models\Role;
use MiniMvc\Cores\Controller;
use MiniMvc\Cores\Request;

class RoleController extends Controller {
    public function index(Request $request) {
        $q = trim((string) $request->input('q', ''));
        $sort = (string) $request->input('sort', 'id');
        $dir = strtolower((string) $request->input('dir', 'asc')) === 'desc' ? 'DESC' : 'ASC';
        $perPage = max(1, min(100, (int) $request->input('per_page', 10)));
        $page = max(1, (int) $request->input('page', 1));

        $query = Role::query();
        if ($q !== '') {
            $needle = '%' . mb_strtolower($q) . '%';
            $query->whereRaw('(LOWER(CAST(id AS CHAR)) LIKE ? OR LOWER(name) LIKE ? OR LOWER(slug) LIKE ?)', [$needle, $needle, $needle]);
        }

        $whitelist = ['id', 'name', 'slug', 'is_admin', 'created_at'];
        if (!in_array($sort, $whitelist, true)) $sort = 'id';

        $total = $query->count();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);

        $roles = $query->orderBy($sort, $dir)->limit($perPage)->offset(($page - 1) * $perPage)->get();

        foreach ($roles as &$role) {
            $role['users_count'] = \App\Models\User::where('role_id', '=', $role['id'])->count();
            $role['collections_count'] = count(Role::collectionIdsFor((int) $role['id']));
        }
        unset($role);

        $this->view('admin/roles/index', [
            'roles' => $roles,
            'q' => $q, 'sort' => $sort, 'dir' => strtolower($dir),
            'page' => $page, 'perPage' => $perPage,
            'total' => $total, 'totalPages' => $totalPages,
        ]);
    }

    public function create() {
        $this->view('admin/roles/form', [
            'editRole' => null,
            'collections' => Collection::orderBy('name')->get(),
            'assignedIds' => [],
            'errors' => $this->getFlash('errors', []),
            'old' => $this->getFlash('old', []),
        ]);
    }

    private function resolveSlug(Request $request): string {
        $name = trim((string) $request->input('name'));
        $slug = strtolower(trim((string) $request->input('slug')));
        if ($slug === '') {
            $slug = trim(strtolower(preg_replace('/[^A-Za-z0-9]+/', '_', $name)), '_');
        }
        return preg_replace('/[^a-z0-9_]/', '', $slug);
    }

    public function store(Request $request) {
        $request->merge(['slug' => $this->resolveSlug($request)]);
        $request->validate([
            'name' => 'required',
            'slug' => 'required|unique:roles,slug',
        ]);

        $id = Role::create([
            'name' => trim((string) $request->input('name')),
            'slug' => (string) $request->input('slug'),
            'is_admin' => 0,
        ]);
        $request->flash('success', 'Role created.');
        Role::syncCollections($id, $request->input('collection_ids') ?? []);

        $this->redirect('/admin/roles');
    }

    public function edit($id) {
        $editRole = Role::find($id);
        if (!$editRole) $this->redirect('/admin/roles');

        $this->view('admin/roles/form', [
            'editRole' => $editRole,
            'collections' => Collection::orderBy('name')->get(),
            'assignedIds' => Role::collectionIdsFor((int) $editRole['id']),
            'errors' => $this->getFlash('errors', []),
            'old' => $this->getFlash('old', []),
        ]);
    }

    public function update(Request $request, $id) {
        $editRole = Role::find($id);
        if (!$editRole) $this->redirect('/admin/roles');

        $request->merge(['slug' => $this->resolveSlug($request)]);
        $request->validate([
            'name' => 'required',
            'slug' => 'required|unique:roles,slug,' . $id,
        ]);

        Role::updateRecord($id, [
            'name' => trim((string) $request->input('name')),
            'slug' => (string) $request->input('slug'),
        ]);
        $request->flash('success', 'Role updated.');
        if ((int) ($editRole['is_admin'] ?? 0) !== 1) {
            Role::syncCollections((int) $id, $request->input('collection_ids') ?? []);
        }

        $this->redirect('/admin/roles');
    }

    public function destroy($id) {
        $editRole = Role::find($id);
        if ($editRole && (int) ($editRole['is_admin'] ?? 0) !== 1) {
            $inUse = \App\Models\User::where('role_id', '=', $id)->count();
            if ($inUse === 0) {
                Role::destroy($id);
            }
        $this->flash('success', 'Role deleted.');
        }
        $this->redirect('/admin/roles');
    }

}