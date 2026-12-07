<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Support;

use App\Http\Responses\ScrolledList;
use Domain\Plans\Data\PhaseTaskPageData;
use Domain\Plans\Models\Phase;
use Inertia\ScrollProp;

/**
 * A phase's task page under its own Inertia path, or the phase's first page when the page's revision is outdated.
 */
final readonly class PhaseTaskPageReader
{
    public function __construct(private PlanOutline $outline) {}

    /**
     * @return array<string, PhaseTaskPageData|ScrollProp<PhaseTaskPageData>>
     */
    public function forPhase(Phase $phase, OutlinePageRequest $input): array
    {
        $page = $this->outline->tasksOf($phase, $input->tasksAfter, $input->revision);

        $key = 'phase'.$page->phase;

        if ($this->hasRevisionChanged($page)) {
            return [$key => $page];
        }

        return [$key => new ScrolledList(new PhaseTaskScroll($page), 'number')];
    }

    private function hasRevisionChanged(\Domain\Plans\Data\PhaseTaskPageData $page): bool
    {
        return (bool) ($page->isRevisionChanged);
    }
}
