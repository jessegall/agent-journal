<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use Domain\Core\Inboxes\Contracts\MessageContract;

/**
 * Writes a message as another journal gets it: without the ids of records and the tokens of keys, which say nothing
 * there.
 */
final class OutgoingText
{
    /**
     * The ids and tokens that stay here, with what stands in their place.
     */
    private const array STAYS = [
        '/\[\[\w+:[0-9a-z]{26}\]\]/i' => '[key]',
        '/\b(\w+):[0-9a-z]{26}\b/i' => '$1',
    ];

    /**
     * The words of the message.
     */
    public static function of(MessageContract $message): string
    {
        return trim((string) preg_replace(array_keys(self::STAYS), array_values(self::STAYS), $message->body));
    }

    /**
     * The words of the message with the names of its files, for a journal that takes no files.
     */
    public static function withFileNames(MessageContract $message): string
    {
        $names = $message->attachedUploads()->pluck('name')->values()->all();

        return FileNameText::under(self::of($message), $names);
    }
}
