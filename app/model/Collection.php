<?php

namespace App\Models;

use MiniMvc\Cores\Model;

class Collection extends Model {

    /** Cari collection berdasarkan slug. */
    public static function findBySlug(string $slug): ?array
    {
        return self::where('slug', '=', $slug)->first();
    }

    /** Semua field milik collection ini, urut. */
    public static function fieldsOf(int $collectionId): array {
        return Field::forCollection($collectionId);
    }
}
