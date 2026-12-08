<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared("
            CREATE TRIGGER transactions_prevent_update BEFORE UPDATE ON transactions
            FOR EACH ROW SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'transactions is append-only: UPDATE is forbidden'
        ");

        DB::unprepared("
            CREATE TRIGGER transactions_prevent_delete BEFORE DELETE ON transactions
            FOR EACH ROW SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'transactions is append-only: DELETE is forbidden'
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS transactions_prevent_update');
        DB::unprepared('DROP TRIGGER IF EXISTS transactions_prevent_delete');
    }
};