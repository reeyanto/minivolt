<?php

namespace App\Controllers\Admin;

use App\Models\Collection;
use App\Models\Entry;
use App\Models\Field;
use MiniMvc\Cores\Controller;
use MiniMvc\Cores\Request;

class EntryController extends Controller {
    /** Slug collection aktif — dipakai untuk folder upload (sejak tipe fileupload). */
    private string $collectionSlug = '';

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
            $target = $targetSlug !== '' ? Collection::query()->where('slug', '=', $targetSlug)->first() : null;
            $opts = [];
            if ($target) {
                $entries = Entry::query()
                    ->where('collection_id', '=', $target['id'])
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

        $where = 'collection_id = ?';
        $params = [(int) $collectionId];

        // Pencarian: cocokkan id atau salah satu field data (LIKE, case-insensitive
        // via LOWER() — kolom hasil JSON_EXTRACT memakai collation case-sensitive)
        if ($q !== '') {
            $needle = '%' . mb_strtolower($q) . '%';
            $parts = ['LOWER(CAST(id AS CHAR)) LIKE ?'];
            $params[] = $needle;
            foreach ($fields as $f) {
                $parts[] = "LOWER(JSON_UNQUOTE(JSON_EXTRACT(data, '$.{$f['name']}'))) LIKE ?";
                $params[] = $needle;
            }
            $where .= ' AND (' . implode(' OR ', $parts) . ')';
        }

        // Sortir: whitelist kolom (id/published + nama field)
        $fieldNames = array_column($fields, 'name');
        if ($sort !== 'id' && $sort !== 'published' && !in_array($sort, $fieldNames, true)) {
            $sort = 'id';
        }
        $orderCol = in_array($sort, ['id', 'published'], true)
            ? $sort
            : "JSON_UNQUOTE(JSON_EXTRACT(data, '$.{$sort}'))";

        $db = \MiniMvc\Cores\Database::getInstance();

        $stmt = $db->prepare("SELECT COUNT(*) AS c FROM entries WHERE {$where}");
        $stmt->execute($params);
        $total = (int) $stmt->fetch()['c'];

        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $stmt = $db->prepare("SELECT * FROM entries WHERE {$where} ORDER BY {$orderCol} {$dir} LIMIT {$perPage} OFFSET {$offset}");
        $stmt->execute($params);

        $entries = [];
        foreach ($stmt->fetchAll() as $row) {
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
        $this->collectionSlug = $collection['slug'];

        [$data, $published] = $this->validatedEntry($request, Field::forCollection((int) $collectionId), '/admin/collections/' . $collectionId . '/entries/create');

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
        $this->collectionSlug = $collection['slug'];

        $entry = Entry::query()
            ->where('collection_id', '=', $collectionId)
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
        $entry = Entry::query()
            ->where('collection_id', '=', $collectionId)
            ->where('id', '=', $entryId)
            ->first();
        if (!$entry) $this->redirect('/admin/collections/' . $collectionId . '/entries');

        // Slug collection wajib di-set juga saat update (folder upload berkas baru).
        $collection = Collection::find($collectionId);
        $this->collectionSlug = $collection['slug'] ?? '';

        [$data, $published] = $this->validatedEntry(
            $request,
            Field::forCollection((int) $collectionId),
            '/admin/collections/' . $collectionId . '/entries/' . $entryId . '/edit',
            Entry::decodeData($entry['data'])
        );

        Entry::updateRecord($entry['id'], [
            'data' => json_encode($data, JSON_UNESCAPED_UNICODE),
            'published' => $published,
        ]);

        $request->flash('success', 'Entry updated.');
        $this->redirect('/admin/collections/' . $collectionId . '/entries');
    }

    public function destroy($collectionId, $entryId) {
        $this->requireAccess($collectionId);
        $entry = Entry::query()
            ->where('collection_id', '=', $collectionId)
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

    /**
     * Validasi nilai entri mengikuti definisi field collection.
     * @return array{0: array, 1: int} [data, published]
     */
    private function validatedEntry(Request $request, array $fields, ?string $backUrl = null, array $existing = []): array {
        $errors = [];
        $data = [];
        $old = [];

        foreach ($fields as $field) {
            $name = $field['name'];
            $label = $field['label'];
            $options = Field::decodeOptions($field['options']);
            $raw = $request->input($name);
            $value = is_scalar($raw) ? trim((string) $raw) : '';

            if ($field['type'] === 'checkbox') {
                $value = !empty($raw) ? 1 : 0;
                if ($field['required'] && $value === 0) {
                    $errors[$name][] = "$label must be checked.";
                }
                $data[$name] = $value;
                $old[$name] = $value;
                continue;
            }

            // File upload: nilai = path berkas yang diunggah (atau path lama saat update).
            if ($field['type'] === 'fileupload') {
                $allowed = $options ?: ['pdf', 'jpg', 'png', 'gif', 'webp', 'doc', 'docx', 'xls', 'xlsx', 'mp3', 'mp4', 'zip'];
                $file = $_FILES[$name] ?? null;
                if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    if ($file['error'] !== UPLOAD_ERR_OK) {
                        $errors[$name][] = "$label failed to upload.";
                    } else {
                        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                        if (!in_array($ext, $allowed, true)) {
                            $errors[$name][] = "$label must be one of these types: " . implode(', ', $allowed) . ".";
                        } else {
                            $dir = __DIR__ . '/../../../public/uploads/' . $this->collectionSlug;
                            if (!is_dir($dir)) mkdir($dir, 0775, true);
                            $stored = uniqid('f_') . '.' . $ext;
                            move_uploaded_file($file['tmp_name'], $dir . '/' . $stored);
                            $value = '/uploads/' . $this->collectionSlug . '/' . $stored;
                            // berkas lama dihapus bila diganti (hindari orphan)
                            if (isset($existing[$name]) && $existing[$name] !== $value) {
                                \App\Support\Uploads::deletePath($existing[$name]);
                            }
                        }
                    }
                } elseif ($value !== '') {
                    // path dikirim eksplisit — pertahankan
                } elseif (isset($existing[$name]) && is_string($existing[$name]) && $existing[$name] !== '') {
                    // tidak ada unggahan baru saat update → pertahankan berkas lama
                    $value = $existing[$name];
                } elseif ($field['required']) {
                    $errors[$name][] = "$label is required.";
                }
                $data[$name] = $value;
                $old[$name] = $value;
                continue;
            }

            // Relasi collection: nilai = id entry dari collection target.
            if ($field['type'] === 'collection') {
                $targetSlug = $options[0] ?? '';
                $target = $targetSlug !== '' ? Collection::query()->where('slug', '=', $targetSlug)->first() : null;
                if ($value !== '') {
                    $exists = $target && Entry::query()
                        ->where('collection_id', '=', $target['id'])
                        ->where('id', '=', $value)
                        ->first();
                    if (!$exists) {
                        $errors[$name][] = "$label must reference an existing entry in '$targetSlug'.";
                    } else {
                        $value = (int) $value;
                    }
                } elseif ($field['required']) {
                    $errors[$name][] = "$label is required.";
                }
                $data[$name] = $value !== '' ? (int) $value : null;
                $old[$name] = $value;
                continue;
            }

            $old[$name] = $value;

            if ($field['required'] && $value === '') {
                $errors[$name][] = "$label is required.";
                continue;
            }
            if ($value === '') {
                $data[$name] = null;
                continue;
            }

            switch ($field['type']) {
                case 'email':
                    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        $errors[$name][] = "$label is not a valid email address.";
                    }
                    break;
                case 'number':
                    if (!is_numeric($value)) {
                        $errors[$name][] = "$label must be a number.";
                        break;
                    }
                    $value = $value + 0;
                    break;
                case 'date':
                    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) || strtotime($value) === false) {
                        $errors[$name][] = "$label must be a valid date (YYYY-MM-DD).";
                    }
                    break;
                case 'radio':
                case 'select':
                    if (!in_array($value, $options, true)) {
                        $errors[$name][] = "$label must be one of the available options.";
                    }
                    break;
            }

            $data[$name] = $value;
        }

        $published = !empty($request->input('published')) ? 1 : 0;

        if ($errors) {
            $request->flash('errors', $errors);
            $request->flash('old', $old);
            $this->redirect($backUrl ?? $_SERVER['HTTP_REFERER'] ?? '/admin/collections');
        }

        return [$data, $published];
    }
}
