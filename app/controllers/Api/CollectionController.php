<?php

namespace App\Controllers\Api;

use App\Models\Collection;
use App\Models\Entry;
use App\Models\Field;
use MiniMvc\Cores\Controller;
use MiniMvc\Cores\Request;

/**
 * Headless API: external consumers read/write content via REST.
 * Every route under /api/v1 is protected by the ApiAuth middleware (X-API-KEY).
 */
class CollectionController extends Controller {
    /** Slug collection aktif — dipakai untuk folder upload via multipart API. */
    private string $collectionSlug = '';

    public function collections() {
        $collections = [];
        foreach (Collection::all() as $c) {
            $collections[] = [
                'name' => $c['name'],
                'slug' => $c['slug'],
                'description' => $c['description'],
                'fields' => array_map(fn ($f) => [
                    'name' => $f['name'],
                    'label' => $f['label'],
                    'type' => $f['type'],
                    'required' => (bool) $f['required'],
                    'options' => Field::decodeOptions($f['options']),
                ], Field::forCollection((int) $c['id'])),
            ];
        }
        $this->json(['data' => $collections]);
    }

    public function index(Request $request, $slug) {
        $collection = Collection::query()->where('slug', '=', $slug)->first();
        if (!$collection) $this->json(['error' => "Collection '$slug' not found."], 404);

        $fields = Field::forCollection((int) $collection['id']);
        $fieldNames = array_column($fields, 'name');

        $query = Entry::query()->where('collection_id', '=', $collection['id']);

        // Only published entries (unless ?published=0 — API key still required).
        $published = $request->input('published', '1');
        $query->where('published', '=', (string) $published === '0' ? 0 : 1);

        // Filter sederhana per field: ?<field_name>=nilai (exact match).
        foreach ($fields as $field) {
            $filter = $request->input($field['name']);
            if ($filter !== null && $filter !== '') {
                $jsonPath = "JSON_UNQUOTE(JSON_EXTRACT(entries.data, '$.{$field['name']}'))";
                $query->where($jsonPath, '=', (string) $filter);
            }
        }

        // Urut: ?sort=<field|id|created_at>&dir=asc|desc
        $sort = (string) $request->input('sort', 'id');
        $dir = strtolower((string) $request->input('dir', 'desc')) === 'asc' ? 'ASC' : 'DESC';
        if ($sort === 'id' || $sort === 'created_at') {
            $query->orderBy($sort, $dir);
        } elseif (in_array($sort, $fieldNames, true)) {
            $query->orderBy("JSON_UNQUOTE(JSON_EXTRACT(entries.data, '$.{$sort}'))", $dir);
        }

        $perPage = max(1, min(100, (int) $request->input('per_page', 10)));
        $page = max(1, (int) $request->input('page', 1));
        $total = $query->count();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $slice = $query->limit($perPage)->offset(($page - 1) * $perPage)->get();

        $this->json([
            'data' => $this->presentEntries($slice, $fields, (string) $request->input('include', '')),
            'meta' => [
                'id' => (int) $collection['id'],
                'collection' => $collection['slug'],
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => (int) ceil($total / $perPage),
            ],
        ]);
    }

    public function show(Request $request, $slug, $id) {
        $entry = $this->findEntry($slug, $id);
        if (!$entry) $this->json(['error' => 'Entry not found.'], 404);
        $fields = Field::forCollection((int) $entry['collection_id']);
        $this->json([
            'data' => $this->presentEntries([$entry], $fields, (string) $request->input('include', ''))[0],
            'meta' => [
                'id' => (int) $entry['collection_id'],
                'collection' => $slug,
            ],
        ]);
    }

    public function store(Request $request, $slug) {
        $collection = Collection::query()->where('slug', '=', $slug)->first();
        if (!$collection) $this->json(['error' => "Collection '$slug' not found."], 404);

        $this->collectionSlug = $collection['slug'];
        [$data, $published, $errors] = $this->validatedData($request, Field::forCollection((int) $collection['id']));
        if ($errors) $this->json(['errors' => $errors], 422);

        $id = Entry::create([
            'collection_id' => (int) $collection['id'],
            'data' => json_encode($data, JSON_UNESCAPED_UNICODE),
            'published' => $published,
        ]);

        $entry = Entry::find($id);
        $this->json(['data' => Entry::present($entry), 'message' => 'Entry created.'], 201);
    }

    public function update(Request $request, $slug, $id) {
        $entry = $this->findEntry($slug, $id);
        if (!$entry) $this->json(['error' => 'Entry not found.'], 404);

        $fields = Field::forCollection((int) $entry['collection_id']);
        $this->collectionSlug = $slug;
        [$data, $published, $errors] = $this->validatedData($request, $fields, true);
        if ($errors) $this->json(['errors' => $errors], 422);

        $current = Entry::decodeData($entry['data']);
        Entry::updateRecord($entry['id'], [
            'data' => json_encode(array_merge($current, $data), JSON_UNESCAPED_UNICODE),
            'published' => $published,
        ]);

        $this->json(['data' => Entry::present(Entry::find($entry['id'])), 'message' => 'Entry updated.']);
    }

    public function destroy($slug, $id) {
        $entry = $this->findEntry($slug, $id);
        if (!$entry) $this->json(['error' => 'Entry not found.'], 404);
        // Berkas unggahan milik entry ikut dihapus.
        \App\Support\Uploads::deleteFor($entry, Field::forCollection((int) $entry['collection_id']));
        Entry::destroy($entry['id']);
        $this->json(['message' => 'Entry deleted.']);
    }

    /** Halaman dokumentasi API ringkas untuk admin. */
    public function docs() {
        $config = require __DIR__ . '/../../config/cms.php';
        $collections = [];
        foreach (Collection::all() as $c) {
            $collections[] = [
                'name' => $c['name'],
                'slug' => $c['slug'],
                'fields' => array_map(fn ($f) => [
                    'name' => $f['name'],
                    'type' => $f['type'],
                    'required' => (bool) $f['required'],
                    'options' => Field::decodeOptions($f['options']),
                ], Field::forCollection((int) $c['id'])),
            ];
        }
        $this->view('admin/api', [
            'apiKey' => $config['api_key'],
            'collections' => $collections,
        ]);
    }

    /**
     * Present entries + resolusi relasi opsional via ?include=<field1,field2>.
     * Field relasi keluar sebagai <field>_id (berisi id target). Tanpa include:
     * JSON ringan. Dengan include: ditambah <field> berisi {id, ...field target}
     * (tanpa timestamp) agar informatif tapi tetap ringan.
     */
    private function presentEntries(array $entries, array $fields, string $includeParam): array {
        $requested = array_filter(array_map('trim', explode(',', $includeParam)));

        // field relasi yang valid: [nama_field => slug_collection_target]
        $relations = [];
        foreach ($fields as $f) {
            if ($f['type'] === 'collection') {
                $relations[$f['name']] = (Field::decodeOptions($f['options']))[0] ?? '';
            }
        }
        $valid = array_values(array_intersect($requested, array_keys($relations)));

        // preload target sekali per (slug, id)
        $cache = [];
        $resolve = function (string $slug, $targetId) use (&$cache) {
            if ($targetId === null || $targetId === '') return null;
            $key = $slug . ':' . $targetId;
            if (!array_key_exists($key, $cache)) {
                $collection = Collection::query()->where('slug', '=', $slug)->first();
                $target = $collection ? Entry::query()
                    ->where('collection_id', '=', $collection['id'])
                    ->where('id', '=', $targetId)
                    ->first() : null;
                if (!$target) { $cache[$key] = null; }
                else {
                    $row = ['id' => (int) $target['id']];
                    foreach (Entry::decodeData($target['data']) as $k => $v) $row[$k] = $v;
                    $cache[$key] = $row;
                }
            }
            return $cache[$key];
        };

        $out = [];
        foreach ($entries as $entry) {
            $row = Entry::present($entry);
            $renamed = [];
            foreach ($row as $key => $value) {
                if (array_key_exists($key, $relations)) {
                    // field relasi → <field>_id; dengan include → <field> berisi objek target
                    $renamed[$key . '_id'] = $value;
                    if (in_array($key, $valid, true)) {
                        $renamed[$key] = $resolve($relations[$key], $value);
                    }
                } else {
                    $renamed[$key] = $value;
                }
            }
            $out[] = $renamed;
        }
        return $out;
    }

    private function findEntry($slug, $id): ?array {
        $collection = Collection::query()->where('slug', '=', $slug)->first();
        if (!$collection) return null;
        return Entry::query()
            ->where('collection_id', '=', $collection['id'])
            ->where('id', '=', $id)
            ->first();
    }

    /**
     * Validasi data entri per definisi field. Mode partial=true (update):
     * field yang tidak dikirim dilewati.
     */
    private function validatedData(Request $request, array $fields, bool $partial = false): array {
        $payload = $request->all();
        $errors = [];
        $data = [];

        foreach ($fields as $field) {
            $name = $field['name'];
            $options = Field::decodeOptions($field['options']);
            $sent = array_key_exists($name, $payload);

            if ($partial && !$sent) continue;

            $raw = $payload[$name] ?? null;

            if ($field['type'] === 'checkbox') {
                $data[$name] = !empty($raw) ? 1 : 0;
                continue;
            }

            // Berkas via multipart/form-data (HTTP client seperti Postman):
            // simpan ke public/uploads/{slug} seperti di admin form.
            if ($field['type'] === 'fileupload') {
                $file = $_FILES[$name] ?? null;
                if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $allowed = $options ?: ['pdf', 'jpg', 'png', 'gif', 'webp', 'doc', 'docx', 'xls', 'xlsx', 'mp3', 'mp4', 'zip'];
                    if ($file['error'] !== UPLOAD_ERR_OK) {
                        $errors[$name][] = "Field {$name} ({$field['label']}) failed to upload.";
                        continue;
                    }
                    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    if (!in_array($ext, $allowed, true)) {
                        $errors[$name][] = "Field {$name} ({$field['label']}) must be one of these types: " . implode(', ', $allowed) . ".";
                        continue;
                    }
                    $dir = __DIR__ . '/../../../public/uploads/' . $this->collectionSlug;
                    if (!is_dir($dir)) mkdir($dir, 0775, true);
                    $stored = uniqid('f_') . '.' . $ext;
                    move_uploaded_file($file['tmp_name'], $dir . '/' . $stored);
                    $data[$name] = '/uploads/' . $this->collectionSlug . '/' . $stored;
                    continue;
                }
                // Via JSON body: nilai string diterima apa adanya (path berkas yang
                // dikelola sendiri) — folder hanya dibuat bila berkas benar-benar diunggah.
            }

            $value = is_scalar($raw) ? trim((string) $raw) : '';

            if ($field['required'] && $value === '') {
                $errors[$name][] = "Field {$name} ({$field['label']}) is required.";
                continue;
            }
            if ($value === '') {
                $data[$name] = null;
                continue;
            }

            switch ($field['type']) {
                case 'email':
                    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        $errors[$name][] = "Field $name is not a valid email.";
                    }
                    break;
                case 'number':
                    if (!is_numeric($value)) {
                        $errors[$name][] = "Field $name must be a number.";
                        break;
                    }
                    $data[$name] = $value + 0; // cast numeric agar API mengirim angka, bukan string
                    break;
                case 'date':
                    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) || strtotime($value) === false) {
                        $errors[$name][] = "Field $name must be a date in YYYY-MM-DD format.";
                    }
                    break;
                case 'radio':
                case 'select':
                    if (!in_array($value, $options, true)) {
                        $errors[$name][] = "Field $name must be one of: " . implode(', ', $options);
                    }
                    break;
                case 'fileupload':
                    // via API: nilai berupa path berkas (unggahan dilakukan lewat admin form)
                    break;
                case 'collection':
                    $targetSlug = $options[0] ?? '';
                    $target = $targetSlug !== '' ? Collection::query()->where('slug', '=', $targetSlug)->first() : null;
                    $exists = $target && Entry::query()
                        ->where('collection_id', '=', $target['id'])
                        ->where('id', '=', $value)
                        ->first();
                    if (!$exists) {
                        $errors[$name][] = "Field $name must reference an existing entry in '$targetSlug'.";
                    } else {
                        $value = (int) $value;
                    }
                    break;
            }

            $data[$name] = $data[$name] ?? $value;
        }

        $published = array_key_exists('published', $payload)
            ? (!empty($payload['published']) ? 1 : 0)
            : 1;

        return [$data, $published, $errors];
    }
}
