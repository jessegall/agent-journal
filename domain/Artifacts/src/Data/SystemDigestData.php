<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Data\JournalData;

/**
 * What one version of a design system gives an agent that draws with it.
 */
final class SystemDigestData extends JournalData
{
    /**
     * @param  array<string, array<string, string>|string>  $values
     * @param  int  $valuesNotGiven
     * @param  list<string>  $components
     */
    public function __construct(
        #[KeyedByName('the group of values, such as color')]
        public readonly array $values,
        public readonly int $valuesNotGiven,
        public readonly array $components,
    ) {}
}
