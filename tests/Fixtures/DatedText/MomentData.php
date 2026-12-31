<?php

declare(strict_types=1);

namespace Tests\Fixtures\DatedText;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;

/**
 * A moment as a text, and one that may not be there.
 */
final class MomentData extends JournalData
{
    /**
     * @param  string  $at
     * @param  Option<string>  $maybeAt
     */
    public function __construct(
        public readonly string $at,
        public readonly Option $maybeAt,
    ) {}
}
