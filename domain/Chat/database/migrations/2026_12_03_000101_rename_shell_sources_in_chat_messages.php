<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('chat_messages')
            ->where('source_type', 'core.shell.command-receipt')
            ->update(['source_type' => 'core.shell.shell-receipt']);

        DB::table('chat_messages')
            ->where('source_type', 'core.shell.command-request')
            ->update(['source_type' => 'core.shell.shell-request']);
    }
};
