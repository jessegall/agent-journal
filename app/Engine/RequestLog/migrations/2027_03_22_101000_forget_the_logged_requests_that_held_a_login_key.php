<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new #[RunsBesideOldVersion('It only deletes a few rows of the log of requests, which no page needs.')]
class extends Migration
{
    public function up(): void
    {
        DB::table('request_log_entries')->where('path', 'like', '%hooks/journal/terminal-subagents%')->delete();
    }
};
