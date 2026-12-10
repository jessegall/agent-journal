<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use Domain\Plans\Models\Phase;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A page of a plan's phase headings in the plan's order, the cursor of the next page while more follow, and the page
 * of one phase's tasks when the reader asked for one.
 *
 * @deprecated
 */
#[TypeScript]
final class PlanOutlineData extends Data
{
    public const int PHASES_PER_PAGE = 50;

    /**
     * @param  list<PhaseHeadingData>  $phases
     */
    public function __construct(
        #[DataCollectionOf(PhaseHeadingData::class)]
        public readonly array $phases,
        public readonly string $phasesAfter,
        public readonly string|Optional $nextPhasesAfter = new Optional(),
    ) {}

    /**
     * One page of phase headings from the headings read after the page's start, one more than a page to know of a next.
     *
     * @param  EloquentCollection<int, Phase>  $headings
     */
    public static function ofHeadings(EloquentCollection $headings, int|null $currentPhase, int $after): self
    {
        $shown = $headings->take(self::PHASES_PER_PAGE);

        $phaseHeadings = $shown->map(fn (Phase $phase) => PhaseHeadingData::ofPhase($phase, $currentPhase));

        $fields = [
            'phases' => array_values($phaseHeadings->all()),
            'phasesAfter' => (string) $after,
        ];

        if ($headings->count() > self::PHASES_PER_PAGE) {
            $fields['nextPhasesAfter'] = (string) $headings[self::PHASES_PER_PAGE - 1]->number;
        }

        return self::from($fields);
    }
}
