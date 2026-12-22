<?php

declare(strict_types=1);

namespace Domain\Memory\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\Settings\Contracts\Settings;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\Models\Memory;
use Domain\Memory\States\MemoryRootState;
use Override;

/**
 * The agent's memories in its overview, the permanent ones first and then the heaviest.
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
        $held = Memory::query()->forActor($actor->actorId())->held();
        $leftOut = $held->count() - $limit;
        $lines = $held->heaviestFirst()->limit($limit)->get()->map(self::lineOf(...))->values()->all();

        if ($leftOut > 0) {
            return [...$lines, __('memory.overview.left_out', ['count' => $leftOut])];
        }

        return $lines;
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
