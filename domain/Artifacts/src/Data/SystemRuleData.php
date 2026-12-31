<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;

/**
 * One rule of a design system with the heading it stands under.
 */
final class SystemRuleData extends JournalData
{
    /**
     * @param  Option<string>  $under
     * @param  string  $text
     */
    public function __construct(
        public readonly Option $under,
        public readonly string $text,
    ) {}
}
