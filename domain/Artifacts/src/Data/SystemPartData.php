<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;

/**
 * One component of a design system with what a search finds it by.
 */
final class SystemPartData extends JournalData
{
    /**
     * @param  string  $name
     * @param  Option<string>  $group
     * @param  Option<string>  $summary
     * @param  string  $lead
     * @param  list<string>  $classes  of its own, the first ones
     * @param  list<string>  $allClasses
     * @param  list<string>  $files
     */
    public function __construct(
        public readonly string $name,
        public readonly Option $group,
        public readonly Option $summary,
        public readonly string $lead,
        public readonly array $classes,
        public readonly array $allClasses,
        public readonly array $files,
    ) {}
}
