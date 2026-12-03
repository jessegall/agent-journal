<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const string PROBLEM = 'core.problems.problem';

    private const string MESSAGE = 'core.messages.message';

    public function up(): void
    {
        DB::table('problems')
            ->whereNotNull('message_id')
            ->select(['id', 'message_id', 'updated_at'])
            ->chunkById(500, function (Collection $problems): void {
                $links = $problems->map(static fn (object $problem): array => [
                    'id' => strtolower((string) Str::ulid()),
                    'source_type' => self::PROBLEM,
                    'source_id' => $problem->id,
                    'target_type' => self::MESSAGE,
                    'target_id' => $problem->message_id,
                    'created_at' => $problem->updated_at,
                    'updated_at' => $problem->updated_at,
                ]);
                DB::table('links')->insertOrIgnore($links->all());
            });

        Schema::table('problems', function (Blueprint $table): void {
            $table->dropColumn('message_id');
        });
    }

    public function down(): void
    {
        Schema::table('problems', function (Blueprint $table): void {
            $table->ulid('message_id')->nullable();
            $table->index(['recipient_type', 'recipient_id', 'message_id']);
        });

        $latest = DB::table('links')
            ->where('source_type', self::PROBLEM)
            ->where('target_type', self::MESSAGE)
            ->whereColumn('source_id', 'problems.id')
            ->orderByDesc('id')
            ->limit(1)
            ->select('target_id');

        DB::table('problems')->update(['message_id' => $latest]);
    }
};
