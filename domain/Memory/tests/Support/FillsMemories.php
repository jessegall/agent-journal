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
     * The length of the longest text a memory holds.
     */
    private const int LONGEST_TEXT = 1000;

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

    /**
     * Gives the actor so many memories of one status, each text the longest a memory holds, numbered from the given one.
     *
     * @param  Actor  $actor
     * @param  MemoryStatus  $status
     * @param  int  $count
     * @param  int  $firstNumber
     * @return list<string> the texts, in the order they were given
     */
    #[WritesRecords('memories of the longest text a memory holds, more than a command makes in the time of a test')]
    private function fillWithLongMemories(Actor $actor, MemoryStatus $status, int $count, int $firstNumber): array
    {
        $texts = [];

        for ($number = $firstNumber; $number < $firstNumber + $count; $number++) {
            $texts[] = str_pad("Memory {$number} ", self::LONGEST_TEXT, '.');
        }

        $rows = [];

        foreach ($texts as $index => $text) {
            $rows[] = [
                'id' => strtolower((string) Str::ulid()),
                'actor_id' => $actor->actorId(),
                'number' => $firstNumber + $index,
                'text' => $text,
                'weight' => 5,
                'status' => $status->value,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::table('memories')->insert($rows);

        return $texts;
    }
}
