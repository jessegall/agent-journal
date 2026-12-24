<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use Domain\Core\Inboxes\Data\CreateMessageData;

/**
 * Names the files of a message in its text, for those that do not stand under it in both journals.
 */
final class FileNameText
{
    /**
     * The text with a line for each file under it, no longer than a message may be.
     *
     * @param  string  $text
     * @param  list<string>  $names
     * @return string
     */
    public static function under(string $text, array $names): string
    {
        $lines = array_map(
            static fn (string $name): string => __('journal-links.messages.file', ['name' => $name]),
            $names,
        );

        $whole = trim(implode("\n\n", [$text, ...$lines]));

        return mb_substr($whole, 0, CreateMessageData::BODY_LENGTH_LIMIT);
    }
}
