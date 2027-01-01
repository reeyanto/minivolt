<?php

namespace App\Controllers\Admin;

use App\Models\Collection;
use App\Models\Entry;
use App\Models\Field;
use MiniMvc\Cores\Controller;
use MiniMvc\Cores\Request;

class CollectionController extends Controller {
    public function index() {
        $userId = $_SESSION['hcms_user_id'] ?? null;
        $user = $userId ? \App\Models\User::find((int) $userId) : null;
        $canManage = $user !== null && \App\Models\User::isAdminUser((int) $userId);

        $collections = $canManage
            ? Collection::all()
            : \App\Models\User::accessibleCollectionsFor((int) $userId);
        foreach ($collections as &$c) {
            $c['fields_count'] = count(Field::forCollection((int) $c['id']));
            $c['entries_count'] = count(Entry::query()->where('collection_id', '=', $c['id'])->select('id')->get());
        }
        unset($c);

        $this->view('admin/collections/index', [
            'canManage' => $canManage,
            'collections' => $collections,
        ]);
    }

    public function create() {
        $userId = $_SESSION['hcms_user_id'] ?? null;
        if ($userId === null || !\App\Models\User::isAdminUser((int) $userId)) {
            http_response_code(403);
            header('Content-Type: text/plain');
            echo '403 — Only administrators can access this area.';
            exit;
        }
        $this->view('admin/collections/form', [
            'collection' => null,
            'errors' => $this->getFlash('errors', []),
            'old' => $this->getFlash('old', []),
        ]);
    }

    public function store(Request $request) {
        $userId = $_SESSION['hcms_user_id'] ?? null;
        if ($userId === null || !\App\Models\User::isAdminUser((int) $userId)) {
            http_response_code(403);
            header('Content-Type: text/plain');
            echo '403 — Only administrators can access this area.';
            exit;
        }
        $data = $this->validated($request);
        Collection::create($data);
        $collection = Collection::query()->where('slug', '=', $data['slug'])->first();

        $request->flash('success', 'Collection created.');
        $this->redirect('/admin/collections/' . $collection['id'] . '/edit');
    }

    public function edit($id) {
        $userId = $_SESSION['hcms_user_id'] ?? null;
        if ($userId === null || !\App\Models\User::isAdminUser((int) $userId)) {
            http_response_code(403);
            header('Content-Type: text/plain');
            echo '403 — Only administrators can access this area.';
            exit;
        }
        $collection = Collection::find($id);
        if (!$collection) $this->redirect('/admin/collections');

        $this->view('admin/collections/form', [
            'collection' => $collection,
            'fields' => Field::forCollection((int) $collection['id']),
            'errors' => $this->getFlash('errors', []),
            'old' => $this->getFlash('old', []),
        ]);
    }

    public function update(Request $request, $id) {
        $userId = $_SESSION['hcms_user_id'] ?? null;
        if ($userId === null || !\App\Models\User::isAdminUser((int) $userId)) {
            http_response_code(403);
            header('Content-Type: text/plain');
            echo '403 — Only administrators can access this area.';
            exit;
        }
        $collection = Collection::find($id);
        if (!$collection) $this->redirect('/admin/collections');

        $data = $this->validated($request, (int) $id, (int) $id);
        Collection::updateRecord($id, $data);

        $request->flash('success', 'Collection updated.');
        $this->redirect('/admin/collections/' . $id . '/edit');
    }

    public function destroy($id) {
        $userId = $_SESSION['hcms_user_id'] ?? null;
        if ($userId === null || !\App\Models\User::isAdminUser((int) $userId)) {
            http_response_code(403);
            header('Content-Type: text/plain');
            echo '403 — Only administrators can access this area.';
            exit;
        }
        Entry::query()->where('collection_id', '=', $id)->delete();
        Field::query()->where('collection_id', '=', $id)->delete();
        $this->flash('success', 'Collection deleted.');
        Collection::destroy($id);
        $this->redirect('/admin/collections');
    }

    /** Validasi collection + slug otomatis dari nama. */
    private function validated(Request $request, ?int $ignoreId = null, ?int $collectionId = null): array {
        $name = trim((string) $request->input('name'));
        $slug = strtolower(trim((string) $request->input('slug')));
        if ($slug === '') {
            $slug = strtolower(preg_replace('/[^A-Za-z0-9]+/', '_', $name));
            $slug = trim($slug, '_');
        }
        $slug = preg_replace('/[^a-z0-9_]/', '', $slug);

        $errors = [];
        if ($name === '') $errors['name'][] = 'Collection name is required.';
        if ($slug === '') $errors['slug'][] = 'Slug is required.';

        $existing = Collection::query()->where('slug', '=', $slug)->first();
        if ($existing && (int) $existing['id'] !== $ignoreId) {
            $errors['slug'][] = "Slug '$slug' is already taken by another collection.";
        }

        if ($errors) {
            $request->flash('errors', $errors);
            $request->flash('old', ['name' => $name, 'slug' => $slug, 'description' => $request->input('description')]);
            $this->redirect($collectionId ? '/admin/collections/' . $collectionId . '/edit' : '/admin/collections/create');
        }

        return [
            'name' => $name,
            'slug' => $slug,
            'description' => trim((string) $request->input('description')) ?: null,
        ];
    }
}
