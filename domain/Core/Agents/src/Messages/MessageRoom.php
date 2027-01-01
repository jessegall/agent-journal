<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\States\HookRoom;
use Domain\Core\Agents\Dto\FileText;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Illuminate\Support\Str;

/**
 * The room for one message in the answer of a hook, so its words and its files together stay below what a driver passes
 * on. The agent opens the rest itself.
 */
final readonly class MessageRoom
{
    /**
     * The most characters of the words of one message.
     */
    private const int WORDS_CHARACTER_LIMIT = 4_000;

    /**
     * The most characters of what the files of one message hold.
     */
    private const int FILES_CHARACTER_LIMIT = 3_000;

    /**
     * @param  HookRoom  $answer  what is left of the answer for all messages together
     */
    public function __construct(private HookRoom $answer = new HookRoom()) {}

    /**
     * The first of the messages that fit in what is left of the answer.
     *
     * @param  array<string, string>  $texts
     * @return array<string, string>
     */
    public function fitting(array $texts): array
    {
        return $this->answer->fitting($texts);
    }

    /**
     * The words of the message, or their start with how to read the rest.
     */
    public function wordsOf(MessageContract $message): string
    {
        if (Str::length($message->body) <= self::WORDS_CHARACTER_LIMIT) {
            return $message->body;
        }

        $start = $this->shownPartOf($message);

        return "{$start}…\n\n".__('agents.messages.text.goes_on', [
            'inbox' => $message->inboxId,
            'message' => $message->id,
        ]);
    }

    /**
     * Whether an agent is shown all the words of the message.
     */
    public function isShownWhole(MessageContract $message): bool
    {
        return Str::length($message->body) <= self::WORDS_CHARACTER_LIMIT;
    }

    /**
     * The part of the message's words the agent is shown.
     */
    public function shownPartOf(MessageContract $message): string
    {
        return Str::substr($message->body, 0, self::WORDS_CHARACTER_LIMIT);
    }

    /**
     * The files as the agent reads them: whole while they fit, and otherwise only named.
     *
     * @param  list<FileText>  $files
     * @return list<string>
     */
    public function filesOf(array $files): array
    {
        $texts = [];
        $left = self::FILES_CHARACTER_LIMIT;

        foreach ($files as $file) {
            $length = Str::length($file->whole);

            if ($length > $left) {
                $texts[] = $file->named;

                continue;
            }

            $texts[] = $file->whole;

            $left -= $length;
        }

        return $texts;
    }
}
