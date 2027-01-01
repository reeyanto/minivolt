<?php

namespace App\Middleware;

/**
 * Lindungi halaman /admin/* — redirect ke login bila belum masuk.
 */
class AdminAuth {
    public function handle(): void {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['hcms_admin'])) {
            header('Location: /admin/login');
            exit;
        }
    }
}
