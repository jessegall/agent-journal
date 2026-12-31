<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps what the owner of a machine that runs processes approved, and what stands for a personal one.
 */
return new #[RunsBesideOldVersion('It adds columns that may be empty or have a default, and fills a few rows.')]
class extends Migration
{
    public function up(): void
    {
        Schema::table('machines', static function (Blueprint $table): void {
            $table->unsignedInteger('approved_places')->nullable();
            $table->unsignedBigInteger('approved_memory_bytes')->nullable();
            $table->unsignedBigInteger('approved_disk_bytes')->nullable();
            $table->boolean('is_attended')->default(true);
            $table->boolean('allows_by_itself')->default(false);
        });

        DB::table('machines')->whereNotNull('process_key_digest')->update([
            'approved_places' => DB::raw('allowed_places'),
            'approved_memory_bytes' => DB::raw('allowed_memory_bytes'),
            'approved_disk_bytes' => DB::raw('allowed_disk_bytes'),
        ]);
    }

    public function down(): void
    {
        Schema::table('machines', static function (Blueprint $table): void {
            $table->dropColumn([
                'approved_places',
                'approved_memory_bytes',
                'approved_disk_bytes',
                'is_attended',
                'allows_by_itself',
            ]);
        });
    }
};
