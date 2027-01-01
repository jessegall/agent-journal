<?php

declare(strict_types=1);

namespace Domain\Artifacts\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Enums\ReleaseFault;

/**
 * What came of making a public copy: its files, or why there is none.
 */
final readonly class ReleaseOutcome
{
    /**
     * @param  list<ReleaseScreen>  $screens
     * @param  Option<ReleaseFault>  $fault
     * @param  Option<ReleasePlay>  $play  the playing file; none for a copy that cannot be played
     */
    public function __construct(
        public array $screens = [],
        public Option $fault = new None(),
        public Option $play = new None(),
    ) {}
}
