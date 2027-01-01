<?php

use MiniMvc\Cores\Migration;

class CreateUsersRolesAccess extends Migration {
    public function up(): void {
        // Roles: admin (bypass semua) + role biasa yang dipetakan ke collection.
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS roles (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(80) NOT NULL,
                slug VARCHAR(80) NOT NULL UNIQUE,
                is_admin TINYINT(1) NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $this->db->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(120) NOT NULL,
                email VARCHAR(190) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                role_id INT NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_users_role FOREIGN KEY (role_id)
                    REFERENCES roles(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Pivot: role mana boleh mengakses collection mana.
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS role_collection (
                role_id INT NOT NULL,
                collection_id INT NOT NULL,
                PRIMARY KEY (role_id, collection_id),
                CONSTRAINT fk_rc_role FOREIGN KEY (role_id)
                    REFERENCES roles(id) ON DELETE CASCADE,
                CONSTRAINT fk_rc_collection FOREIGN KEY (collection_id)
                    REFERENCES collections(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Seed: role admin + editor, dan user admin awal dari config .env.
        $config = require __DIR__ . '/../config/cms.php';

        $this->db->exec("INSERT INTO roles (name, slug, is_admin) VALUES ('Administrator', 'admin', 1)");
        $this->db->exec("INSERT INTO roles (name, slug, is_admin) VALUES ('Editor', 'editor', 0)");

        $adminRoleId = (int) $this->db->query("SELECT id FROM roles WHERE slug = 'admin'")->fetchColumn();
        $hash = $config['admin']['hash'] !== ''
            ? $config['admin']['hash']
            : password_hash($config['admin']['password'], PASSWORD_DEFAULT);

        $stmt = $this->db->prepare("
            INSERT INTO users (name, email, password_hash, role_id)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$config['admin']['name'], $config['admin']['email'], $hash, $adminRoleId]);
    }

    public function down(): void {
        $this->db->exec("DROP TABLE IF EXISTS role_collection");
        $this->db->exec("DROP TABLE IF EXISTS users");
        $this->db->exec("DROP TABLE IF EXISTS roles");
    }
}
