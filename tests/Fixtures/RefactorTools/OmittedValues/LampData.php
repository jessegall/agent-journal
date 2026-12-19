<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OmittedValues;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A lamp with values that may be left out.
 */
final class LampData extends JournalData
{
    /**
     * @param  string  $label
     * @param  Option<string>  $shade
     * @param  list<string>  $colours
     * @param  bool  $isLit
     * @param  bool  $isDimmed
     * @param  Option<string>  $room
     * @param  bool  $isSafe
     */
    public function __construct(
        public readonly string $label,
        public readonly Option $shade,
        public readonly array $colours = [],
        public readonly bool $isLit = false,
        public readonly bool $isDimmed = false,
        public readonly Option $room = new None(),
        public readonly bool $isSafe = true,
    ) {}
}
