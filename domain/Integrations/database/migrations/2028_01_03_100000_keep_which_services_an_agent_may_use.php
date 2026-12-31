<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new #[RunsBesideOldVersion('Makes and fills a new table the old version never reads.')] class extends Migration
{
    /**
     * Keeps for an agent which services it may use and which agent is above it.
     */
    public function up(): void
    {
        Schema::create('agent_service_limits', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('actor_id')->unique();
            $table->ulid('parent_actor_id')->nullable();
            $table->boolean('is_limited')->default(false);
            $table->jsonb('accesses')->default('{}');
            $table->timestampsTz();
            $table->index('is_limited', 'agent_service_limits_limited')->where('is_limited', true);
        });

        DB::table('agents')
            ->join('agents as parents', 'parents.id', '=', 'agents.parent_id')
            ->select('agents.id', 'agents.actor_id', 'parents.actor_id as parent_actor_id')
            ->chunkById(500, static function (Collection $agents): void {
                DB::table('agent_service_limits')->insert($agents->map(static fn (object $agent): array => [
                    'id' => Str::lower((string) Str::ulid()),
                    'actor_id' => $agent->actor_id,
                    'parent_actor_id' => $agent->parent_actor_id,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                ])->all());
            }, 'agents.id', 'id');
    }

    /**
     * Drops them.
     */
    public function down(): void
    {
        Schema::dropIfExists('agent_service_limits');
    }
};
