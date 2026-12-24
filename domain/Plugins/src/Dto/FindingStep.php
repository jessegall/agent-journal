<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Where a finding stands among those a filter leaves, and which one comes before it, after it and first in the next file.
 */
final readonly class FindingStep
{
    /**
     * @param  int  $position
     * @param  int  $count
     * @param  Option<string>  $previousId
     * @param  Option<string>  $nextId
     * @param  Option<string>  $nextFileId
     */
    public function __construct(
        public int $position,
        public int $count,
        public Option $previousId = new None(),
        public Option $nextId = new None(),
        public Option $nextFileId = new None(),
    ) {}
}
