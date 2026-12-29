<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Memory\Enums\MemoryStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WritesRecords;

/**
 * Gives an actor more memories than one query gives back.
 */
trait FillsMemories
{
    /**
     * Gives the actor so many active memories, each a little lighter than the one before until the lightest weight.
     */
    #[WritesRecords('more memories than a command makes in the time of a test')]
    private function fillWithMemories(Actor $actor, int $count): void
    {
        $memories = array_map(static fn (int $number): array => [
            'id' => strtolower((string) Str::ulid()),
            'actor_id' => $actor->actorId(),
            'number' => 1000 + $number,
            'text' => "Fact {$number}",
            'weight' => max(1, 9 - $number),
            'status' => MemoryStatus::Active->value,
            'created_at' => now(),
            'updated_at' => now(),
        ], range(1, $count));

        DB::table('memories')->insert($memories);
    }
}
