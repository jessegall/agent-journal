<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Support;

use App\Http\Responses\ScrolledList;
use Domain\Plans\Data\PhaseTaskPageData;
use Domain\Plans\Models\Phase;
use Inertia\ScrollProp;

/**
 * A phase's task page as a scroll under the phase's own root key, or the phase's first page as a plain value when the
 * page's revision is outdated, so the client reseeds it.
 *
 * @deprecated
 */
final readonly class PhaseTaskPageReader
{
    public const string KEY_PREFIX = 'phaseTasks';

    public function __construct(private PlanOutline $outline) {}

    /**
     * The root key one phase's tasks come back under, apart from every other phase.
     */
    public static function keyOf(int $phase): string
    {
        return self::KEY_PREFIX.'_'.$phase;
    }

    /**
     * @return PhaseTaskPageData|ScrollProp<PhaseTaskPageData>
     */
    public function forPhase(Phase $phase, OutlinePageRequest $input): PhaseTaskPageData|ScrollProp
    {
        $page = $this->outline->tasksOf($phase, $input->tasksAfter, $input->revision);

        if ($this->hasRevisionChanged($page)) {
            return $page;
        }

        return ScrolledList::selected(new PhaseTaskScroll($page), 'number');
    }

    private function hasRevisionChanged(PhaseTaskPageData $page): bool
    {
        return (bool) ($page->isRevisionChanged);
    }
}
