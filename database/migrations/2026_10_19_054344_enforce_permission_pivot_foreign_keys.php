<?php

declare(strict_types=1);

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

        Schema::table($tables['model_has_permissions'], static function (Blueprint $table) use ($tables, $permission): void {
            $table->foreign($permission)->references('id')->on($tables['permissions'])->cascadeOnDelete();
        });

        Schema::table($tables['model_has_roles'], static function (Blueprint $table) use ($tables, $role): void {
            $table->foreign($role)->references('id')->on($tables['roles'])->cascadeOnDelete();
        });

        Schema::table($tables['role_has_permissions'], static function (Blueprint $table) use ($tables, $role, $permission): void {
            $table->foreign($role)->references('id')->on($tables['roles'])->cascadeOnDelete();
            $table->foreign($permission)->references('id')->on($tables['permissions'])->cascadeOnDelete();
        });
    }
};
