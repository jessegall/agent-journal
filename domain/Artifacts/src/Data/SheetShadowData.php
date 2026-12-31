<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Data\JournalData;

/**
 * One shadow of a design system with its value in each theme.
 */
final class SheetShadowData extends JournalData
{
    /**
     * @param  string  $name
     * @param  array<string, string>  $values
     */
    public function __construct(
        public readonly string $name,
        #[KeyedByName('the theme, or SystemToken::EVERY_THEME without themes')]
        public readonly array $values,
    ) {}
}
