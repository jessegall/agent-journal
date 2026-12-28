<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use Domain\Core\Inboxes\Contracts\MessageContract;
use Illuminate\Support\Str;

/**
 * The room for text in the answer of one hook. A driver cuts off a longer answer, so what does not fit waits for the
 * next one.
 */
final readonly class HookRoom
{
    /**
     * The most characters of all texts together, below the ten thousand Claude Code passes on.
     */
    private const int LENGTH = 8_000;

    /**
     * The most characters of the words of one message.
     */
    private const int MESSAGE_LENGTH = 4_000;

    /**
     * The words of the message, or their start with how to read the rest.
     */
    public function wordsOf(MessageContract $message): string
    {
        if (Str::length($message->body) <= self::MESSAGE_LENGTH) {
            return $message->body;
        }

        $start = Str::substr($message->body, 0, self::MESSAGE_LENGTH);

        return "{$start}…\n\n".__('agents.messages.text.goes_on', [
            'inbox' => $message->inboxId,
            'message' => $message->id,
        ]);
    }

    /**
     * The first of the texts that fit together; the first one always does.
     *
     * @param  array<string, string>  $texts
     * @return array<string, string>
     */
    public function fitting(array $texts): array
    {
        $fitting = [];
        $length = 0;

        foreach ($texts as $key => $text) {
            $length += Str::length($text);

            if ($fitting !== [] && $length > self::LENGTH) {
                break;
            }

            $fitting[$key] = $text;
        }

        return $fitting;
    }
}
