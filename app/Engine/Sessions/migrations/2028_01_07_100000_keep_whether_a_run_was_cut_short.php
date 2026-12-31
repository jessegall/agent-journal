<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A run keeps whether its turn was cut short, until another run takes up its work.
 */
return new #[RunsBesideOldVersion('Adds a column with a default, and makes its index online.')] class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::table('driver_runs', static function (Blueprint $table): void {
            $table->boolean('is_cut_short')->default(false);
        });

        DB::statement('create index concurrently driver_runs_cut_short_index on driver_runs (actor_id) where is_cut_short');
    }

    public function down(): void
    {
        Schema::table('driver_runs', static function (Blueprint $table): void {
            $table->dropColumn('is_cut_short');
        });
    }
};
