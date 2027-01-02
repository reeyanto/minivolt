<?php

namespace App\Controllers\Admin;

use App\Models\Collection;
use App\Models\Field;
use MiniMvc\Cores\Controller;
use MiniMvc\Cores\Request;

/**
 * Sinkronisasi field sebuah collection — dipanggil oleh field builder
 * (drag & drop) dengan seluruh state field dalam satu request.
 */
class FieldController extends Controller {
    private array $types;

    public function __construct() {
        $config = require __DIR__ . '/../../config/cms.php';
        $this->types = array_keys($config['field_types']);
    }

    public function sync(Request $request, $collectionId) {
        $userId = $_SESSION['hcms_user_id'] ?? null;
        $user = $userId ? \App\Models\User::find((int) $userId) : null;
        if (!$user || !\App\Models\User::isAdminUser((int) $userId)) $this->json(['error' => 'Forbidden.'], 403);

        $collection = Collection::find($collectionId);
        if (!$collection) $this->json(['error' => 'Collection not found.'], 404);

        $payload = $request->jsonBody();
        $incoming = $payload['fields'] ?? null;
        if (!is_array($incoming)) $this->json(['error' => 'Invalid fields payload.'], 422);

        $clean = [];
        $seen = [];
        $order = 0;
        // Kumpulkan SEMUA error per field (index = urutan field di canvas)
        // agar pesan bisa ditampilkan tepat di tiap field, bukan berhenti di yang pertama.
        $fieldErrors = [];

        foreach ($incoming as $row) {
            [$cleanField, $errors] = $this->normalizeField($row, $seen);
            if ($errors) $fieldErrors[(string) $order] = $errors;
            $seen[$cleanField['name']] = true;
            $cleanField['sort_order'] = $order++;
            $clean[] = $cleanField;
        }

        if ($fieldErrors) $this->json(['field_errors' => $fieldErrors], 422);

        Field::where('collection_id', '=', $collectionId)->delete();
        foreach ($clean as $row) {
            Field::create(['collection_id' => (int) $collectionId] + $row);
        }

        $this->json([
            'message' => count($clean) . ' fields saved.',
            'fields' => Field::forCollection((int) $collectionId),
        ]);
    }

    /**
     * Normalisasi + validasi satu field dari payload builder.
     * @return array{0: array, 1: array} [baris bersih (tanpa sort_order), daftar error]
     */
    private function normalizeField(array $row, array $seen): array {
        $label = trim((string) ($row['label'] ?? ''));
        $name = strtolower(preg_replace('/[^A-Za-z0-9]+/', '_', (string) ($row['name'] ?? $label)));
        $name = trim($name, '_');
        $type = (string) ($row['type'] ?? '');
        $required = !empty($row['required']);
        $options = array_values(array_filter(array_map('trim', (array) ($row['options'] ?? [])), fn ($o) => $o !== ''));

        $errors = [];
        if ($label === '') $errors[] = "Label is required.";
        if ($name === '') $errors[] = "Field name is required.";
        if (!in_array($type, $this->types, true)) $errors[] = "Unknown type '$type'.";
        if (isset($seen[$name])) $errors[] = "Duplicate field name '$name'.";
        if (in_array($type, ['radio', 'select'], true) && count($options) < 2) {
            $errors[] = "Needs at least 2 options.";
        }
        // fileupload: options = ekstensi yang diizinkan (minimal 1)
        if ($type === 'fileupload' && count($options) < 1) {
            $errors[] = "Requires at least 1 allowed extension (e.g. pdf, jpg).";
        }
        // collection: options = slug collection target (harus ada)
        if ($type === 'collection') {
            if (count($options) !== 1) {
                $errors[] = "Requires exactly 1 target collection slug.";
            } elseif (!Collection::findBySlug($options[0])) {
                $errors[] = "Target collection '{$options[0]}' does not exist.";
            }
        }

        return [[
            'label' => $label,
            'name' => $name,
            'type' => $type,
            'options' => in_array($type, ['radio', 'select', 'fileupload', 'collection'], true) ? json_encode($options, JSON_UNESCAPED_UNICODE) : null,
            'required' => $required ? 1 : 0,
        ], $errors];
    }
}
