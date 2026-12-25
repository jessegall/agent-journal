<?php

declare(strict_types=1);

namespace Domain\Memory\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\Overview\Dto\OverviewList;
use App\Engine\Overview\Enums\ShorteningTurn;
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
        $remembered = Memory::query()->forActor($actor->actorId());
        $permanent = $remembered->clone()->permanent()->heaviestFirst()->get()->map(self::lineOf(...))->values()->all();
        $limit = $this->settings->numberOf(MemoryRootState::OVERVIEW_MEMORY_LIMIT) - count($permanent);
        $fading = self::listOf($remembered->active(), max(0, $limit));

        if ($fading->lines === [] && $fading->leftOutCount === 0) {
            return $permanent;
        }

        return [...$permanent, $fading];
    }

    /**
     * The heaviest memories of those that fade.
     *
     * @param  ModelQuery<Memory>  $active
     * @param  int  $limit  the most it names
     * @return OverviewList
     */
    private static function listOf(ModelQuery $active, int $limit): OverviewList
    {
        $leftOut = $active->count() - $limit;

        return new OverviewList(
            lines: $active->heaviestFirst()->limit($limit)->get()->map(self::lineOf(...))->values()->all(),
            turn: ShorteningTurn::Third,
            keptCount: 0,
            leftOutCount: max(0, $leftOut),
            leftOutText: 'memory.overview.left_out',
        );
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
