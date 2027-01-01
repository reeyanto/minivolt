<?php

namespace App\Models;

use MiniMvc\Cores\Model;

class User extends Model {
    public static function findByEmail(string $email): ?array {
        return self::query()->where('email', '=', $email)->first();
    }

    public static function roleOf(int $userId): ?array {
        $user = self::find($userId);
        return $user ? Role::find((int) $user['role_id']) : null;
    }

    public static function isAdminUser(int $userId): bool {
        $role = self::roleOf($userId);
        return $role !== null && (int) ($role['is_admin'] ?? 0) === 1;
    }

    /** Apakah user ini boleh mengakses collection tertentu? */
    public static function canAccessCollection(int $userId, int $collectionId): bool {
        $role = self::roleOf($userId);
        if ($role === null) return false;
        return Role::canAccessRow($role, $collectionId);
    }

    /** Collection yang boleh diakses user (untuk menu sidebar). */
    public static function accessibleCollectionsFor(int $userId): array {
        $all = Collection::query()->orderBy('name')->get();
        return array_values(array_filter(
            $all,
            fn ($c) => self::canAccessCollection($userId, (int) $c['id'])
        ));
    }
}
