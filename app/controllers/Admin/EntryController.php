<?php

namespace App\Controllers\Admin;

use App\Models\Collection;
use App\Models\Entry;
use App\Models\Field;
use App\Support\EntryValidator;
use MiniMvc\Cores\Controller;
use MiniMvc\Cores\Request;

class EntryController extends Controller {
    /**
     * Opsi untuk field bertipe collection: daftar entry dari collection target
     * dalam bentuk [id => label]. Label diambil dari field judul (judul/title/
     * name/nama/label); bila kosong, pakai nilai scalar pertama; bila tidak ada
     * sama sekali, jatuh ke "Entry #id".
     */
    private function relationOptions(array $fields): array {
        $out = [];
        foreach ($fields as $field) {
            if ($field['type'] !== 'collection') continue;
            $targetSlug = (Field::decodeOptions($field['options']))[0] ?? '';
            $target = $targetSlug !== '' ? Collection::findBySlug($targetSlug) : null;
            $opts = [];
            if ($target) {
                $entries = Entry::where('collection_id', '=', $target['id'])
                    ->where('published', '=', 1)
                    ->orderBy('id')
                    ->get();
                foreach ($entries as $e) {
                    $data = json_decode($e['data'] ?? '{}', true) ?: [];
                    $label = '';
                    foreach (['judul', 'title', 'name', 'nama', 'label'] as $key) {
                        if (!empty($data[$key]) && is_scalar($data[$key])) { $label = trim((string) $data[$key]); break; }
                    }
                    if ($label === '') {
                        foreach ($data as $v) {
                            if (is_scalar($v) && trim((string) $v) !== '') { $label = trim((string) $v); break; }
                        }
                    }
                    $opts[(string) $e['id']] = $label !== '' ? $label : "Entry #{$e['id']}";
                }
            }
            $out[$field['name']] = $opts;
        }
        return $out;
    }

    /** 403 bila user saat ini tidak punya akses ke collection. */
    private function requireAccess($collectionId): void {
        $userId = $_SESSION['hcms_user_id'] ?? null;
        $user = $userId ? \App\Models\User::find((int) $userId) : null;
        if (!$user || !\App\Models\User::canAccessCollection((int) $userId, (int) $collectionId)) {
            http_response_code(403);
            header('Content-Type: text/plain');
            echo '403 — You do not have access to this collection.';
            exit;
        }
    }

    public function index(Request $request, $collectionId) {
        $this->requireAccess($collectionId);
        $collection = Collection::find($collectionId);
        if (!$collection) $this->redirect('/admin/collections');

        $fields = Field::forCollection((int) $collectionId);

        $q = trim((string) $request->input('q', ''));
        $sort = (string) $request->input('sort', 'id');
        $dir = strtolower((string) $request->input('dir', 'desc')) === 'asc' ? 'ASC' : 'DESC';
        $perPage = max(1, min(100, (int) $request->input('per_page', 10)));
        $page = max(1, (int) $request->input('page', 1));

        $query = $this->entryQuery((int) $collectionId, $fields, $q, $sort);

        $total = $query->count();

        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);

        $entries = [];
        foreach ($query->limit($perPage)->offset(($page - 1) * $perPage)->get() as $row) {
            $row['data_decoded'] = Entry::decodeData($row['data']);
            $entries[] = $row;
        }

        $this->view('admin/entries/index', [
            'collection' => $collection,
            'fields' => $fields,
            'entries' => $entries,
            'q' => $q,
            'sort' => $sort,
            'dir' => strtolower($dir),
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
            'totalPages' => $totalPages,
        ]);
    }

    /**
     * Query entri + pencarian & sortir.
     * Pencarian: cocokkan id atau salah satu field data (LIKE, case-insensitive
     * via LOWER() — kolom hasil JSON_EXTRACT memakai collation case-sensitive).
     * Sortir: whitelist kolom (id/published + nama field).
     */
    private function entryQuery(int $collectionId, array $fields, string $q, string $sort) {
        $query = Entry::where('collection_id', '=', $collectionId);

        if ($q !== '') {
            $needle = '%' . mb_strtolower($q) . '%';
            $parts = ['LOWER(CAST(id AS CHAR)) LIKE ?'];
            $bind = [$needle];
            foreach ($fields as $f) {
                $parts[] = "LOWER(JSON_UNQUOTE(JSON_EXTRACT(data, '$.{$f['name']}'))) LIKE ?";
                $bind[] = $needle;
            }
            $query->whereRaw('(' . implode(' OR ', $parts) . ')', $bind);
        }

        $fieldNames = array_column($fields, 'name');
        if ($sort !== 'id' && $sort !== 'published' && !in_array($sort, $fieldNames, true)) {
            $sort = 'id';
        }
        $orderCol = in_array($sort, ['id', 'published'], true)
            ? $sort
            : "JSON_UNQUOTE(JSON_EXTRACT(data, '$.{$sort}'))";

        return $query->orderBy($orderCol);
    }

    public function create($collectionId) {
        $this->requireAccess($collectionId);
        $collection = Collection::find($collectionId);
        if (!$collection) $this->redirect('/admin/collections');

        $this->view('admin/entries/form', [
            'collection' => $collection,
            'fields' => Field::forCollection((int) $collectionId),
            'relationOptions' => $this->relationOptions(Field::forCollection((int) $collectionId)),
            'entry' => null,
            'errors' => $this->getFlash('errors', []),
            'old' => $this->getFlash('old', []),
        ]);
    }

    public function store(Request $request, $collectionId) {
        $this->requireAccess($collectionId);
        $collection = Collection::find($collectionId);
        if (!$collection) $this->redirect('/admin/collections');
        [$data, $published] = EntryValidator::validate($request, Field::forCollection((int) $collectionId), [
            'backUrl' => '/admin/collections/' . $collectionId . '/entries/create',
            'slug' => $collection['slug'],
        ]);

        Entry::create([
            'collection_id' => (int) $collectionId,
            'data' => json_encode($data, JSON_UNESCAPED_UNICODE),
            'published' => $published,
        ]);

        $request->flash('success', 'Entry created.');
        $this->redirect('/admin/collections/' . $collectionId . '/entries');
    }

    public function edit($collectionId, $entryId) {
        $this->requireAccess($collectionId);
        $collection = Collection::find($collectionId);
        if (!$collection) $this->redirect('/admin/collections');
        $entry = Entry::where('collection_id', '=', $collectionId)
            ->where('id', '=', $entryId)
            ->first();
        if (!$entry) $this->redirect('/admin/collections/' . $collectionId . '/entries');

        $this->view('admin/entries/form', [
            'collection' => $collection,
            'fields' => Field::forCollection((int) $collectionId),
            'relationOptions' => $this->relationOptions(Field::forCollection((int) $collectionId)),
            'entry' => $entry,
            'errors' => $this->getFlash('errors', []),
            'old' => $this->getFlash('old', []),
        ]);
    }

    public function update(Request $request, $collectionId, $entryId) {
        $this->requireAccess($collectionId);
        $entry = Entry::where('collection_id', '=', $collectionId)
            ->where('id', '=', $entryId)
            ->first();
        if (!$entry) $this->redirect('/admin/collections/' . $collectionId . '/entries');

        // Slug collection wajib di-set juga saat update (folder upload berkas baru).
        $collection = Collection::find($collectionId);
        [$data, $published] = EntryValidator::validate($request, Field::forCollection((int) $collectionId), [
            'backUrl' => '/admin/collections/' . $collectionId . '/entries/' . $entryId . '/edit',
            'existing' => Entry::decodeData($entry['data']),
            'slug' => $collection['slug'],
        ]);

        Entry::updateRecord($entry['id'], [
            'data' => json_encode($data, JSON_UNESCAPED_UNICODE),
            'published' => $published,
        ]);

        $request->flash('success', 'Entry updated.');
        $this->redirect('/admin/collections/' . $collectionId . '/entries');
    }

    public function destroy($collectionId, $entryId) {
        $this->requireAccess($collectionId);
        $entry = Entry::where('collection_id', '=', $collectionId)
            ->where('id', '=', $entryId)
            ->first();
        if ($entry) {
            // Berkas unggahan milik entry ikut dihapus.
            \App\Support\Uploads::deleteFor($entry, Field::forCollection((int) $collectionId));
            Entry::destroy($entry['id']);
        }
        $this->flash('success', 'Entry deleted.');
        $this->redirect('/admin/collections/' . $collectionId . '/entries');
    }

}
