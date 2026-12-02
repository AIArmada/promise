<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE INDEX IF NOT EXISTS records_profile_id_is_archived_created_at_id_index ON records (profile_id, is_archived, created_at, id)');
        DB::statement('CREATE INDEX IF NOT EXISTS obligations_record_id_status_due_on_index ON obligations (record_id, status, due_on)');
        DB::statement('CREATE INDEX IF NOT EXISTS reminders_status_effective_date_index ON reminders (status, (COALESCE(snoozed_until, remind_on)))');
        DB::statement('CREATE INDEX IF NOT EXISTS notifications_notifiable_type_notifiable_id_created_at_index ON notifications (notifiable_type, notifiable_id, created_at)');
        DB::statement('CREATE INDEX IF NOT EXISTS notifications_notifiable_type_notifiable_id_read_at_index ON notifications (notifiable_type, notifiable_id, read_at)');
        DB::statement("CREATE UNIQUE INDEX IF NOT EXISTS repayment_plans_one_active_per_period ON repayment_plans (budget_period_id) WHERE status = 'active'");
    }
};
