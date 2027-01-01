<?php

namespace App\Middleware;

/**
 * Lindungi API publik — wajib header X-API-KEY (atau ?api_key=) cocok dengan .env.
 */
class ApiAuth {
    public function handle(): void {
        $config = require __DIR__ . '/../config/cms.php';
        $provided = $_SERVER['HTTP_X_API_KEY'] ?? ($_GET['api_key'] ?? '');

        if ($config['api_key'] === '' || !hash_equals($config['api_key'], (string) $provided)) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Unauthorized: API key tidak valid.']);
            exit;
        }
    }
}
