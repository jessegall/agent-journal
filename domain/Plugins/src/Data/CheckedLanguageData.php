<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Illuminate\Support\Number;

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

    /**
     * What the check read of the language, in a few words.
     */
    public function line(): string
    {
        $words = [
            'language' => $this->language,
            'files' => Number::format($this->files),
            'unread' => Number::format($this->unread),
        ];

        if ($this->unread > 0) {
            return __('plugins.languages.partly', $words);
        }

        return __('plugins.languages.read', $words);
    }
}
