<?php

namespace App\Controllers\Admin;

use App\Models\Collection;
use App\Models\Role;
use MiniMvc\Cores\Controller;
use MiniMvc\Cores\Request;

class RoleController extends Controller {
    public function index() {
        $roles = Role::query()->orderBy('id')->get();
        foreach ($roles as &$role) {
            $role['users_count'] = count(\App\Models\User::query()->where('role_id', '=', $role['id'])->select('id')->get());
            $role['collections_count'] = count(Role::collectionIdsFor((int) $role['id']));
        }
        unset($role);

        $this->view('admin/roles/index', [
            'roles' => $roles,
        ]);
    }

    public function create() {
        $this->view('admin/roles/form', [
            'editRole' => null,
            'collections' => Collection::query()->orderBy('name')->get(),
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
            'collections' => Collection::query()->orderBy('name')->get(),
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
            $inUse = count(\App\Models\User::query()->where('role_id', '=', $id)->select('id')->get());
            if ($inUse === 0) {
                Role::destroy($id);
            }
        $this->flash('success', 'Role deleted.');
        }
        $this->redirect('/admin/roles');
    }

}