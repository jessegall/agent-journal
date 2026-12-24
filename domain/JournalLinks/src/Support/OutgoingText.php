<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Domain\Core\Inboxes\Data\CreateMessageData;

/**
 * Writes a message as another journal gets it: without the ids of records and the tokens of keys, which say nothing
 * there, and with the names of its files, as the files themselves stay here.
 */
final class OutgoingText
{
    /**
     * Each thing that stays here with what stands in its place.
     */
    private const array STAYS = [
        '/\[\[\w+:[0-9a-z]{26}\]\]/i' => '[key]',
        '/\b(\w+):[0-9a-z]{26}\b/i' => '$1',
    ];

    /**
     * The words of the message, its files read with it.
     */
    public static function of(MessageContract $message): string
    {
        $words = (string) preg_replace(array_keys(self::STAYS), array_values(self::STAYS), $message->body);

        $files = $message->attachedUploads()->map(
            static fn (UploadContract $file): string => __('journal-links.messages.file', ['name' => $file->name]),
        );

        $text = trim(implode("\n\n", [$words, ...$files]));

        return mb_substr($text, 0, CreateMessageData::BODY_LENGTH_LIMIT);
    }
}
