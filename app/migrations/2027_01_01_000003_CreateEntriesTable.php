<?php

use MiniMvc\Cores\Migration;

class CreateEntriesTable extends Migration {
    public function up(): void {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS entries (
                id INT AUTO_INCREMENT PRIMARY KEY,
                collection_id INT NOT NULL,
                data JSON NOT NULL,
                published TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_entries_collection FOREIGN KEY (collection_id)
                    REFERENCES collections(id) ON DELETE CASCADE,
                INDEX idx_entries_collection_published (collection_id, published)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    public function down(): void {
        $this->db->exec("DROP TABLE IF EXISTS entries");
    }
}
