<?php

declare(strict_types=1);

namespace Domain\Memory\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\Models\Memory;
use Override;

/**
 * Every memory of the agent in its overview, the permanent ones first and then the heaviest.
 */
final readonly class MemoryOverviewSection implements OverviewSection
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heading(): string
    {
        return __('memory.overview.heading');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function priority(): int
    {
        return 1000;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linesFor(Actor $actor): array
    {
        $remembered = Memory::query()->forActor($actor->actorId());
        $permanent = $remembered->clone()->permanent()->heaviestFirst()->inParts();
        $fading = $remembered->active()->heaviestFirst()->inParts();

        return $permanent->concat($fading)->map(self::lineOf(...))->collect()->values()->all();
    }

    /**
     * The line that shows the memory.
     */
    private static function lineOf(Memory $memory): string
    {
        if ($memory->status->is(MemoryStatus::Permanent)) {
            return __('memory.overview.permanent', [
                'id' => $memory->id,
                'number' => $memory->number,
                'memory' => $memory->text,
            ]);
        }

        return __('memory.overview.memory', [
            'id' => $memory->id,
            'number' => $memory->number,
            'weight' => $memory->weight,
            'memory' => $memory->text,
        ]);
    }
}
