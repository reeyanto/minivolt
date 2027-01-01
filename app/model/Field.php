<?php

namespace App\Models;

use MiniMvc\Cores\Model;

class Field extends Model {
    public static function forCollection(int $collectionId): array {
        return self::query()->where('collection_id', '=', $collectionId)
            ->orderBy('sort_order')->get();
    }

    /** options JSON -> array */
    public static function decodeOptions(?string $json): array {
        $decoded = json_decode((string) $json, true);
        return is_array($decoded) ? $decoded : [];
    }
}
