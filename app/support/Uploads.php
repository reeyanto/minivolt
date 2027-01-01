<?php

namespace App\Support;

/**
 * Pembersihan berkas unggahan milik entry (dipanggil saat entry dihapus).
 * Hanya berkas di dalam public/uploads yang boleh dihapus.
 */
class Uploads
{
    /** Hapus satu path unggahan (dipakai saat berkas diganti dengan yang baru). */
    public static function deletePath(?string $path): void
    {
        if (!is_string($path) || $path === '' || strpos($path, '/uploads/') !== 0) return;
        $base = realpath(__DIR__ . '/../../public');
        $full = realpath($base . $path);
        if ($full && strpos($full, $base . DIRECTORY_SEPARATOR . 'uploads') === 0 && is_file($full)) {
            @unlink($full);
        }
    }

    /** Hapus semua berkas fileupload yang dirujuk data entry. */
    public static function deleteFor(array $entry, array $fields): void
    {
        $data = json_decode($entry['data'] ?? '{}', true) ?: [];
        $base = realpath(__DIR__ . '/../../public');

        foreach ($fields as $f) {
            if (($f['type'] ?? '') !== 'fileupload') continue;
            $path = $data[$f['name']] ?? null;
            if (!is_string($path) || $path === '' || strpos($path, '/uploads/') !== 0) continue;

            $full = realpath($base . $path);
            if ($full && strpos($full, $base . DIRECTORY_SEPARATOR . 'uploads') === 0 && is_file($full)) {
                @unlink($full);
            }
        }
    }
}
