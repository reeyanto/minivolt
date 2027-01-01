<?php
namespace App\Controllers;

use MiniMvc\Cores\Controller;

class HomeController extends Controller {
    /**
     * / dan /admin: pengunjung yang belum login diarahkan ke halaman login,
     * yang sudah login diarahkan ke daftar collection.
     */
    public function index() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        header('Location: ' . (empty($_SESSION['hcms_admin']) ? '/admin/login' : '/admin/collections'));
        exit;
    }
}
