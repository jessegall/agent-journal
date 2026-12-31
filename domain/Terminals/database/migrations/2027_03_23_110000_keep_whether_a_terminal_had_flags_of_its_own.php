<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new #[RunsBesideOldVersion('It adds a column with a default, which the installed version leaves out.')] class extends Migration
{
    /**
     * Keeps whether the terminal of a chat was started with flags of its own.
     */
    public function up(): void
    {
        Schema::table('terminal_chats', function (Blueprint $table): void {
            $table->boolean('has_own_flags')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('terminal_chats', function (Blueprint $table): void {
            $table->dropColumn('has_own_flags');
        });
    }
};
