<?php

namespace App\Models;

use MiniMvc\Cores\Model;

class Collection extends Model {
    /** Semua field milik collection ini, urut. */
    public static function fieldsOf(int $collectionId): array {
        return Field::forCollection($collectionId);
    }
}
