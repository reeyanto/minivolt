<?php

namespace App\Support;

/**
 * Pembersihan berkas unggahan milik entry (dipanggil saat entry dihapus).
 * Hanya berkas di dalam public/uploads yang boleh dihapus.
 */
class Uploads
{
    /** Whitelist ekstensi default bila field tidak mendefinisikan options. */
    public static function defaultExtensions(): array
    {
        return ['pdf', 'jpg', 'png', 'gif', 'webp', 'doc', 'docx', 'xls', 'xlsx', 'mp3', 'mp4', 'zip'];
    }

    /**
     * Simpan berkas unggahan ke public/uploads/{slug}.
     * @return array{ok:bool, skip:bool, path:?string, reason:?string}
     *         reason: 'upload' (error PHP) | 'ext' (ekstensi tidak diizinkan)
     */
    public static function storeUpload(?array $file, string $slug, array $allowed): array
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'skip' => true, 'path' => null, 'reason' => null];
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'skip' => false, 'path' => null, 'reason' => 'upload'];
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) {
            return ['ok' => false, 'skip' => false, 'path' => null, 'reason' => 'ext'];
        }
        $base = realpath(__DIR__ . '/../../public');
        $dir = $base . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $slug;
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $stored = uniqid('f_') . '.' . $ext;
        move_uploaded_file($file['tmp_name'], $dir . DIRECTORY_SEPARATOR . $stored);
        return ['ok' => true, 'skip' => false, 'path' => '/uploads/' . $slug . '/' . $stored, 'reason' => null];
    }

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
