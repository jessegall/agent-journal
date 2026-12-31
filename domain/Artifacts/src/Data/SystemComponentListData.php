<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Data\JournalData;

/**
 * Every component of a design system, one line each in its group.
 */
final class SystemComponentListData extends JournalData
{
    /**
     * @param  int  $components
     * @param  array<string, list<string>>  $groups
     */
    public function __construct(
        public readonly int $components,
        #[KeyedByName('the name of each group')]
        public readonly array $groups,
    ) {}
}
