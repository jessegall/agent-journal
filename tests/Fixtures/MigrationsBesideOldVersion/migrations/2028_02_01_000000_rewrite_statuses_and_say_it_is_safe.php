<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Domain\Records\Enums\RecordStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new #[RunsBesideOldVersion('It only rewrites a few rows.')] class extends Migration
{
    public function up(): void
    {
        DB::table('records')->where('status', 'open')->update(['status' => RecordStatus::Closed->value]);
    }
};
