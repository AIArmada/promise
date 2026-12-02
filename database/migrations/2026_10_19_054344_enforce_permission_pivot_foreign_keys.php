<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = config('permission.table_names');
        $columns = config('permission.column_names');
        $role = $columns['role_pivot_key'] ?? 'role_id';
        $permission = $columns['permission_pivot_key'] ?? 'permission_id';

        $this->ensureForeignKey($tables['model_has_permissions'], $permission, $tables['permissions']);
        $this->ensureForeignKey($tables['model_has_roles'], $role, $tables['roles']);
        $this->ensureForeignKey($tables['role_has_permissions'], $role, $tables['roles']);
        $this->ensureForeignKey($tables['role_has_permissions'], $permission, $tables['permissions']);
    }

    private function ensureForeignKey(string $tableName, string $column, string $foreignTable): void
    {
        foreach (Schema::getForeignKeys($tableName) as $foreignKey) {
            if ($foreignKey['columns'] !== [$column]) {
                continue;
            }
            if ($foreignKey['foreign_table'] !== $foreignTable || $foreignKey['foreign_columns'] !== ['id'] || $foreignKey['on_delete'] !== 'cascade') {
                throw new RuntimeException("Unexpected foreign key on {$tableName}.{$column}; reconcile the existing constraint before migrating.");
            }

            return;
        }

        Schema::table($tableName, static function (Blueprint $table) use ($column, $foreignTable): void {
            $table->foreign($column)->references('id')->on($foreignTable)->cascadeOnDelete();
        });
    }
};
