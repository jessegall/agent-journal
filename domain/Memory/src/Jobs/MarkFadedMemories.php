<?php

declare(strict_types=1);

namespace Domain\Memory\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\Contracts\ChatApi;
use Domain\Memory\Dto\FadedMemory;
use Domain\Memory\Marks\FadedMemoriesMark;
use Illuminate\Support\Str;

/**
 * Marks in the chat of a run what a compaction did to the memories of its agent.
 */
final readonly class MarkFadedMemories implements Job
{
    /**
     * @param  list<FadedMemory>  $memories
     * @param  Option<RunOrigin>  $origin  the run whose context was compacted; none outside a run
     */
    public function __construct(public array $memories, public Option $origin = new None()) {}

    /**
     * Writes the mark with how many memories lost a weight and how many went, the removed ones first in its dialog.
     */
    public function handle(ChatApi $chat): void
    {
        foreach ($this->origin as $origin) {
            [$removed, $lowered] = collect($this->memories)->partition('isRemoved');
            $facts = [];

            foreach ([...$removed, ...$lowered] as $memory) {
                $facts[__('memory.mark.number', ['number' => $memory->number])] = $memory->toLine();
            }

            $textKey = match (true) {
                $removed->isEmpty() => 'memory.mark.faded_count',
                $lowered->isEmpty() => 'memory.mark.removed_count',
                default => 'memory.mark.faded_and_removed_count',
            };

            $preview = __($textKey, [
                'lowered' => $lowered->count(),
                'removed' => $removed->count(),
            ]);

            $chat->mark(
                $origin,
                self::class,
                FadedMemoriesMark::KEY,
                (string) Str::ulid(),
                FadedMemoriesMark::KEY,
                $preview,
                ['memories' => $facts],
            );
        }
    }
}
