<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;

/**
 * How much of one language a check read: its files, and those it could not read with why.
 */
final class CheckedLanguageData extends JournalData
{
    /**
     * @param  string  $language  as the checker names it, such as TypeScript
     * @param  int  $files  those it read
     * @param  int  $unread
     * @param  Option<string>  $reason  why it did not read the rest; none when it read them all
     */
    public function __construct(
        public readonly string $language,
        public readonly int $files,
        public readonly int $unread,
        public readonly Option $reason,
    ) {}
}
