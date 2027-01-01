<?php

// Method override (layer app): form HTML hanya bisa POST, jadi operasi
// PUT/PATCH/DELETE dikirim sebagai POST + field _method (atau header
// X-HTTP-Method-Override). Diaktifkan sebelum route didaftarkan.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $override = strtoupper(trim((string) ($_POST['_method'] ?? $_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'] ?? '')));
    if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
        $_SERVER['REQUEST_METHOD'] = $override;
    }
}

use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\CollectionController;
use App\Controllers\Admin\EntryController;
use App\Controllers\Admin\FieldController;
use App\Controllers\Admin\ProfileController;
use App\Controllers\Admin\RoleController;
use App\Controllers\Admin\UserController;
use App\Controllers\Api\CollectionController as ApiCollectionController;
use App\Controllers\HomeController;
use App\Middleware\AdminAuth;
use App\Middleware\ApiAuth;
use App\Middleware\SuperAdmin;
use MiniMvc\Cores\Router;

Router::get('/', [HomeController::class, 'index']);
Router::get('/admin', [HomeController::class, 'index']);

/*
|----------------------------------------------------------------------
| Admin (login + kelola collection/field/entry)
|----------------------------------------------------------------------
*/
Router::get('/admin/login', [AuthController::class, 'showLogin']);
Router::post('/admin/login', [AuthController::class, 'login']);
Router::get('/admin/logout', [AuthController::class, 'logout']);

Router::get('/admin/collections', [CollectionController::class, 'index'], [AdminAuth::class]);
Router::get('/admin/collections/create', [CollectionController::class, 'create'], [AdminAuth::class]);
Router::post('/admin/collections', [CollectionController::class, 'store'], [AdminAuth::class]);
Router::get('/admin/collections/{id}/edit', [CollectionController::class, 'edit'], [AdminAuth::class]);
Router::post('/admin/collections/{id}', [CollectionController::class, 'update'], [AdminAuth::class]);
Router::post('/admin/collections/{id}/delete', [CollectionController::class, 'destroy'], [AdminAuth::class]);

// Field builder (drag & drop) - sinkron seluruh field collection dalam 1 request.
Router::post('/admin/collections/{id}/fields', [FieldController::class, 'sync'], [AdminAuth::class]);

Router::get('/admin/collections/{collectionId}/entries', [EntryController::class, 'index'], [AdminAuth::class]);
Router::get('/admin/collections/{collectionId}/entries/create', [EntryController::class, 'create'], [AdminAuth::class]);
Router::post('/admin/collections/{collectionId}/entries', [EntryController::class, 'store'], [AdminAuth::class]);
Router::get('/admin/collections/{collectionId}/entries/{entryId}/edit', [EntryController::class, 'edit'], [AdminAuth::class]);
Router::post('/admin/collections/{collectionId}/entries/{entryId}', [EntryController::class, 'update'], [AdminAuth::class]);
Router::post('/admin/collections/{collectionId}/entries/{entryId}/delete', [EntryController::class, 'destroy'], [AdminAuth::class]);


/*
|----------------------------------------------------------------------
| Profile (semua user login)
|----------------------------------------------------------------------
*/
Router::get('/admin/profile', [ProfileController::class, 'show'], [AdminAuth::class]);
Router::post('/admin/profile', [ProfileController::class, 'update'], [AdminAuth::class]);

/*
|----------------------------------------------------------------------
| Users & Roles (hanya role administrator)
|----------------------------------------------------------------------
*/
Router::get('/admin/users', [UserController::class, 'index'], [AdminAuth::class, SuperAdmin::class]);
Router::get('/admin/users/create', [UserController::class, 'create'], [AdminAuth::class, SuperAdmin::class]);
Router::post('/admin/users', [UserController::class, 'store'], [AdminAuth::class, SuperAdmin::class]);
Router::get('/admin/users/{id}/edit', [UserController::class, 'edit'], [AdminAuth::class, SuperAdmin::class]);
Router::put('/admin/users/{id}', [UserController::class, 'update'], [AdminAuth::class, SuperAdmin::class]);
Router::delete('/admin/users/{id}', [UserController::class, 'destroy'], [AdminAuth::class, SuperAdmin::class]);

Router::get('/admin/roles', [RoleController::class, 'index'], [AdminAuth::class, SuperAdmin::class]);
Router::get('/admin/roles/create', [RoleController::class, 'create'], [AdminAuth::class, SuperAdmin::class]);
Router::post('/admin/roles', [RoleController::class, 'store'], [AdminAuth::class, SuperAdmin::class]);
Router::get('/admin/roles/{id}/edit', [RoleController::class, 'edit'], [AdminAuth::class, SuperAdmin::class]);
Router::put('/admin/roles/{id}', [RoleController::class, 'update'], [AdminAuth::class, SuperAdmin::class]);
Router::delete('/admin/roles/{id}', [RoleController::class, 'destroy'], [AdminAuth::class, SuperAdmin::class]);

/*
|----------------------------------------------------------------------
| Headless API (X-API-KEY) - dokumentasi: /admin/api
|----------------------------------------------------------------------
*/
Router::get('/admin/api', [ApiCollectionController::class, 'docs'], [AdminAuth::class]);
Router::get('/api/v1', [ApiCollectionController::class, 'collections'], [ApiAuth::class]);
Router::get('/api/v1/{slug}', [ApiCollectionController::class, 'index'], [ApiAuth::class]);
Router::post('/api/v1/{slug}', [ApiCollectionController::class, 'store'], [ApiAuth::class]);
Router::get('/api/v1/{slug}/{id}', [ApiCollectionController::class, 'show'], [ApiAuth::class]);
// Sejak minimvc v1.4.0: verbs REST penuh.
Router::put('/api/v1/{slug}/{id}', [ApiCollectionController::class, 'update'], [ApiAuth::class]);
Router::patch('/api/v1/{slug}/{id}', [ApiCollectionController::class, 'update'], [ApiAuth::class]);
Router::delete('/api/v1/{slug}/{id}', [ApiCollectionController::class, 'destroy'], [ApiAuth::class]);
