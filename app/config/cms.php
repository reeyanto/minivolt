<?php

/**
 * Konfigurasi Headless CMS — dibaca langsung dari .env di root proyek
 * (pola parser sama dengan app/config/database.php, tanpa menyentuh core).
 */
$envPath = __DIR__ . '/../../.env';
$env = [];
if (file_exists($envPath)) {
    foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        [$k, $v] = explode('=', $line, 2);
        $env[trim($k)] = trim($v);
    }
}

return [
    'api_key'  => $env['API_KEY'] ?? '',
    'admin' => [
        'name'     => $env['ADMIN_NAME'] ?? 'Administrator',
        'email'    => $env['ADMIN_EMAIL'] ?? 'admin@minivolt.local',
        // Disimpan sebagai hash bcrypt agar .env tidak berisi password polos.
        'hash'     => $env['ADMIN_PASSWORD_HASH'] ?? '',
        'password' => $env['ADMIN_PASSWORD'] ?? 'password', // fallback dev; hash diprioritaskan
    ],
    'field_types' => [
        'text'     => 'Text (satu baris)',
        'textarea' => 'Textarea (paragraf)',
        'number'   => 'Number (angka)',
        'email'    => 'Email',
        'date'     => 'Date (tanggal)',
        'radio'    => 'Radio (pilih satu)',
        'select'   => 'Dropdown (pilih satu)',
        'checkbox'   => 'Checkbox (boolean)',
        'fileupload' => 'File Upload (unggah berkas)',
        'collection' => 'Collection (relasi antar resource)',
    ],
];
