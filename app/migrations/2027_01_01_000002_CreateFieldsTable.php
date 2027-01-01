<?php

use MiniMvc\Cores\Migration;

class CreateFieldsTable extends Migration {
    public function up(): void {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS fields (
                id INT AUTO_INCREMENT PRIMARY KEY,
                collection_id INT NOT NULL,
                label VARCHAR(120) NOT NULL,
                name VARCHAR(80) NOT NULL,
                type VARCHAR(30) NOT NULL,
                options JSON NULL,
                required TINYINT(1) NOT NULL DEFAULT 0,
                sort_order INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_fields_collection FOREIGN KEY (collection_id)
                    REFERENCES collections(id) ON DELETE CASCADE,
                UNIQUE KEY uq_fields_collection_name (collection_id, name)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    public function down(): void {
        $this->db->exec("DROP TABLE IF EXISTS fields");
    }
}
