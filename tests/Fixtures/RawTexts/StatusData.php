<?php

declare(strict_types=1);

namespace Tests\Fixtures\RawTexts;

use App\Engine\Data\JournalData;

/**
 * A page value with two words a page shows, given as named arguments.
 */
final class StatusData extends JournalData
{
    public function __construct(
        public readonly string $reconnecting,
        public readonly string $retry,
    ) {}

    public static function texts(): self
    {
        return new self(
            reconnecting: 'Reconnecting…',
            retry: 'Retry',
        );
    }
}
