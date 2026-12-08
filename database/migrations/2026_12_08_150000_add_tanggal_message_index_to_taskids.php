<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function indexExists(string $table, string $indexName): bool
    {
        $indexes = DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]);
        return !empty($indexes);
    }

    public function up(): void
    {
        $taskTables = ['data_taskids', 'qlkp_data_taskids', 'qltmg_data_taskids'];
        foreach ($taskTables as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            if (!$this->indexExists($table, 'idx_tanggal_message')) {
                DB::statement("ALTER TABLE `{$table}` ADD INDEX `idx_tanggal_message` (`tanggal`, `message`(150))");
            }
        }
    }

    public function down(): void
    {
        $taskTables = ['data_taskids', 'qlkp_data_taskids', 'qltmg_data_taskids'];
        foreach ($taskTables as $table) {
            if (Schema::hasTable($table) && $this->indexExists($table, 'idx_tanggal_message')) {
                DB::statement("ALTER TABLE `{$table}` DROP INDEX `idx_tanggal_message`");
            }
        }
    }
};
