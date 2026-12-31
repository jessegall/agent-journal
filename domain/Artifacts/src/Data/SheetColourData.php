<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;

/**
 * One colour of a design system with its value in each theme.
 */
final class SheetColourData extends JournalData
{
    /**
     * @param  string  $name
     * @param  Option<string>  $usage
     * @param  array<string, string>  $values
     */
    public function __construct(
        public readonly string $name,
        public readonly Option $usage,
        #[KeyedByName('the theme, or SystemToken::EVERY_THEME without themes')]
        public readonly array $values,
    ) {}
}
