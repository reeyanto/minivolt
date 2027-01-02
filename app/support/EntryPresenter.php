<?php

namespace App\Support;

use App\Models\Collection;
use App\Models\Entry;
use App\Models\Field;

/**
 * Present entries + resolusi relasi opsional via ?include=<field1,field2>.
 * Field relasi keluar sebagai <field>_id (berisi id target). Tanpa include:
 * JSON ringan. Dengan include: ditambah <field> berisi {id, ...field target}
 * (tanpa timestamp) agar informatif tapi tetap ringan.
 */
class EntryPresenter
{
    public static function presentAll(array $entries, array $fields, string $includeParam): array
    {
        $requested = array_filter(array_map('trim', explode(',', $includeParam)));

        // field relasi yang valid: [nama_field => slug_collection_target]
        $relations = [];
        foreach ($fields as $f) {
            if ($f['type'] === 'collection') {
                $relations[$f['name']] = (Field::decodeOptions($f['options']))[0] ?? '';
            }
        }
        $valid = array_values(array_intersect($requested, array_keys($relations)));

        $out = [];
        foreach ($entries as $entry) {
            $row = Entry::present($entry);
            $renamed = [];
            foreach ($row as $key => $value) {
                if (array_key_exists($key, $relations)) {
                    // field relasi -> <field>_id; dengan include -> <field> berisi objek target
                    $renamed[$key . '_id'] = $value;
                    if (in_array($key, $valid, true)) {
                        $renamed[$key] = self::resolve($relations[$key], $value);
                    }
                } else {
                    $renamed[$key] = $value;
                }
            }
            $out[] = $renamed;
        }
        return $out;
    }

    /** Muat objek entry target (cache 1x per slug+id agar tidak N+1). */
    private static function resolve(string $slug, $targetId): ?array
    {
        static $cache = [];
        if ($targetId === null || $targetId === '') return null;
        $key = $slug . ':' . $targetId;
        if (!array_key_exists($key, $cache)) {
            $collection = Collection::findBySlug($slug);
            $target = $collection ? Entry::where('collection_id', '=', $collection['id'])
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
    }
}
