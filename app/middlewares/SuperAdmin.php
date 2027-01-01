<?php

namespace App\Middleware;

/**
 * Khusus area manajemen (users/roles/collection builder):
 * hanya role dengan is_admin = 1 yang boleh lewat.
 */
class SuperAdmin {
    public function handle(): void {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $userId = $_SESSION['hcms_user_id'] ?? null;

        $ok = $userId !== null && \App\Models\User::isAdminUser((int) $userId);
        if (!$ok) {
            http_response_code(403);
            header('Content-Type: text/plain');
            echo '403 — Only administrators can access this area.';
            exit;
        }
    }
}
