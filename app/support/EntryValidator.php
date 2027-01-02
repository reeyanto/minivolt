<?php

namespace App\Support;

use App\Models\Collection;
use App\Models\Entry;
use App\Models\Field;
use MiniMvc\Cores\Request;

/**
 * Validasi nilai entri mengikuti definisi field collection (form admin).
 * Saat validasi gagal: flash errors + old, redirect balik, lalu exit.
 * @return array{0: array, 1: int} [data, published]
 */
class EntryValidator
{
    public static function validate(Request $request, array $fields, array $cfg): array
    {
        $errors = [];
        $data = [];
        $old = [];
        $slug = $cfg['slug'] ?? '';
        $existing = $cfg['existing'] ?? [];

        foreach ($fields as $field) {
            $name = $field['name'];
            $label = $field['label'];
            $options = Field::decodeOptions($field['options']);
            $raw = $request->input($name);
            $value = is_scalar($raw) ? trim((string) $raw) : '';

            if ($field['type'] === 'checkbox') {
                $value = !empty($raw) ? 1 : 0;
                if ($field['required'] && $value === 0) {
                    $errors[$name][] = "$label must be checked.";
                }
                $data[$name] = $value;
                $old[$name] = $value;
                continue;
            }

            if ($field['type'] === 'fileupload') {
                $result = self::validateFile($name, $label, $options, $existing, $slug, (bool) $field['required'], $value);
                if ($result['error'] !== null) {
                    $errors[$name][] = $result['error'];
                } else {
                    $data[$name] = $result['value'];
                    $old[$name] = $result['value'];
                }
                continue;
            }

            if ($field['type'] === 'collection') {
                $result = self::validateRelation($value, $label, $options, $field['required']);
                if ($result['error'] !== null) {
                    $errors[$name][] = $result['error'];
                }
                $data[$name] = $result['value'];
                $old[$name] = $result['value'];
                continue;
            }

            $old[$name] = $value;

            if ($field['required'] && $value === '') {
                $errors[$name][] = "$label is required.";
                continue;
            }
            if ($value === '') {
                $data[$name] = null;
                continue;
            }

            switch ($field['type']) {
                case 'email':
                    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        $errors[$name][] = "$label is not a valid email address.";
                    }
                    break;
                case 'number':
                    if (!is_numeric($value)) {
                        $errors[$name][] = "$label must be a number.";
                        break;
                    }
                    $value = $value + 0;
                    break;
                case 'date':
                    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) || strtotime($value) === false) {
                        $errors[$name][] = "$label must be a valid date (YYYY-MM-DD).";
                    }
                    break;
                case 'radio':
                case 'select':
                    if (!in_array($value, $options, true)) {
                        $errors[$name][] = "$label must be one of the available options.";
                    }
                    break;
            }

            $data[$name] = $value;
        }

        $published = !empty($request->input('published')) ? 1 : 0;

        if ($errors) {
            $request->flash('errors', $errors);
            $request->flash('old', $old);
            header('Location: ' . ($cfg['backUrl'] ?? $_SERVER['HTTP_REFERER'] ?? '/admin/collections'));
            exit;
        }

        return [$data, $published];
    }

    /** @return array{value:string|int|null, error:?string} */
    private static function validateFile(string $name, string $label, array $options, array $existing, string $slug, bool $required, string $postedValue): array
    {
        $allowed = $options ?: Uploads::defaultExtensions();
        $value = '';
        $file = $_FILES[$name] ?? null;

        if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $result = Uploads::storeUpload($file, $slug, $allowed);
            if (!$result['ok']) {
                return ['value' => '', 'error' => $result['reason'] === 'upload'
                    ? "$label failed to upload."
                    : "$label must be one of these types: " . implode(', ', $allowed) . "."];
            }
            $value = $result['path'];
            // berkas lama dihapus bila diganti (hindari orphan)
            if (isset($existing[$name]) && $existing[$name] !== $value) {
                Uploads::deletePath($existing[$name]);
            }
            return ['value' => $value, 'error' => null];
        }

        if ($postedValue !== '') {
            // path dikirim eksplisit — pertahankan
            return ['value' => $postedValue, 'error' => null];
        }
        if (isset($existing[$name]) && is_string($existing[$name]) && $existing[$name] !== '') {
            // tidak ada unggahan baru saat update -> pertahankan berkas lama
            return ['value' => $existing[$name], 'error' => null];
        }
        if (isset($existing[$name]) && $existing[$name] !== '') {
            return ['value' => $existing[$name], 'error' => null];
        }
        if ($required) {
            return ['value' => '', 'error' => "$label is required."];
        }
        return ['value' => '', 'error' => null];
    }

    /** @return array{value:int|null, error:?string} */
    private static function validateRelation(string $value, string $label, array $options, bool $required): array
    {
        $targetSlug = $options[0] ?? '';
        if ($value !== '') {
            $target = $targetSlug !== '' ? Collection::findBySlug($targetSlug) : null;
            $exists = $target && Entry::where('collection_id', '=', $target['id'])
                ->where('id', '=', $value)
                ->first();
            if (!$exists) {
                return ['value' => null, 'error' => "$label must reference an existing entry in '$targetSlug'."];
            }
            return ['value' => (int) $value, 'error' => null];
        }
        if ($required) {
            return ['value' => null, 'error' => "$label is required."];
        }
        return ['value' => null, 'error' => null];
    }
}
