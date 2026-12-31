<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;

/**
 * One component of a design system as its page lists it.
 */
final class SheetComponentData extends JournalData
{
    /**
     * @param  Option<string>  $group
     * @param  Option<string>  $summary
     * @param  bool  $hasPreview
     * @param  string  $digest  of its files, so a change is seen
     */
    public function __construct(
        public readonly Option $group,
        public readonly Option $summary,
        public readonly bool $hasPreview,
        public readonly string $digest,
    ) {}
}
