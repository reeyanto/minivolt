<?php

namespace App\Models;

use MiniMvc\Cores\Model;

class Entry extends Model {
    protected static string $table = 'entries';

    /** data JSON -> array */
    public static function decodeData(?string $json): array {
        $decoded = json_decode((string) $json, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Gabungkan data JSON dengan id + timestamp untuk keluaran API.
     * Urutan field: id, published → data entry → created_at, updated_at
     * (collection_id tidak ikut — informasi collection ada di meta respons).
     */
    public static function present(array $entry): array {
        $data = self::decodeData($entry['data'] ?? null);

        $out = [];
        foreach (['id', 'published'] as $key) {
            if (array_key_exists($key, $entry)) $out[$key] = $entry[$key];
        }
        foreach ($data as $key => $value) {
            $out[$key] = $value;
        }
        foreach (['created_at', 'updated_at'] as $key) {
            if (array_key_exists($key, $entry)) $out[$key] = $entry[$key];
        }

        return $out;
    }
}
