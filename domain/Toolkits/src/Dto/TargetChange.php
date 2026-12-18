<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Jobs\ObserveToolkitTarget;

/**
 * The work that follows reconciling a profile's selection: a new build when its driver's target is known and has none
 * yet, or an observation of the target first when it is not known yet; none of either for a retired selection.
 */
final class TargetChange extends JournalDto
{
    /**
     * @param  Option<BuildRequest>  $request
     * @param  Option<ObserveToolkitTarget>  $observation
     */
    public function __construct(
        public readonly Option $request,
        public readonly Option $observation,
    ) {}

    /**
     * No work at all, as for the selection of a profile that is gone.
     */
    public static function none(): self
    {
        return new self(None::create(), None::create());
    }
}
