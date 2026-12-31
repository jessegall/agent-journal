<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;

/**
 * One component a search found.
 */
final class FoundComponentData extends JournalData
{
    /**
     * @param  string  $name
     * @param  Option<string>  $use
     * @param  list<string>  $classes
     * @param  list<string>  $files
     */
    public function __construct(
        public readonly string $name,
        public readonly Option $use,
        public readonly array $classes,
        public readonly array $files,
    ) {}
}
