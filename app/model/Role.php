<?php

namespace App\Models;

use MiniMvc\Cores\Database;
use MiniMvc\Cores\Model;
use MiniMvc\Cores\QueryBuilder;

class Role extends Model {
    public function isAdmin(): bool {
        return (int) ($this['is_admin'] ?? 0) === 1;
    }

    private static function pivot(): QueryBuilder {
        return new QueryBuilder(Database::getInstance(), 'role_collection');
    }

    /** ID collection yang dipetakan ke sebuah role. */
    public static function collectionIdsFor(int $roleId): array {
        $rows = self::pivot()
            ->select('collection_id')
            ->where('role_id', '=', $roleId)
            ->get();
        return array_map('intval', array_column($rows, 'collection_id'));
    }

    /** Ganti pemetaan collection sebuah role (hanya baris role terkait yang disentuh). */
    public static function syncCollections(int $roleId, array $collectionIds): void {
        self::pivot()
            ->where('role_id', '=', $roleId)
            ->delete();
        $pivot = self::pivot();
        foreach (array_unique(array_map('intval', $collectionIds)) as $cid) {
            $pivot->insert(['role_id' => $roleId, 'collection_id' => $cid]);
        }
    }

    /** Apakah role (row) boleh mengakses collection tertentu? */
    public static function canAccessRow(array $role, int $collectionId): bool {
        if ((int) ($role['is_admin'] ?? 0) === 1) return true;
        return in_array($collectionId, self::collectionIdsFor((int) $role['id']), true);
    }

    /** Role berdasarkan slug (mis. 'admin'). */
    public static function bySlug(string $slug): ?array {
        return self::query()->where('slug', '=', $slug)->first();
    }
}
