<?php

declare(strict_types=1);

namespace Domain\Memory\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\Settings\Contracts\Settings;
use Domain\Memory\Models\Memory;
use Domain\Memory\States\MemoryRootState;
use Override;

/**
 * The agent's memories in its overview, the heaviest first.
 */
final readonly class MemoryOverviewSection implements OverviewSection
{
    public function __construct(private Settings $settings) {}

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
    public function linesFor(Actor $actor): array
    {
        $limit = $this->settings->numberOf(MemoryRootState::OVERVIEW_MEMORY_LIMIT);
        $active = Memory::query()->forActor($actor->actorId())->active();
        $leftOut = $active->count() - $limit;
        $lines = $active->heaviestFirst()->limit($limit)->get()->map(self::lineOf(...))->values()->all();

        return $leftOut > 0 ? [...$lines, __('memory.overview.left_out', ['count' => $leftOut])] : $lines;
    }

    /**
     * The line that shows the memory.
     */
    private static function lineOf(Memory $memory): string
    {
        return __('memory.overview.memory', [
            'id' => $memory->id,
            'number' => $memory->number,
            'weight' => $memory->weight,
            'memory' => $memory->text,
        ]);
    }
}
