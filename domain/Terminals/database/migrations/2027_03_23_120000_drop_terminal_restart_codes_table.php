<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new #[RunsBesideOldVersion('The installed version reads and writes this table nowhere.')] class extends Migration
{
    /**
     * Drops the restart grants, which no journal gives or takes any more.
     */
    public function up(): void
    {
        Schema::dropIfExists('terminal_restart_codes');
    }
};
