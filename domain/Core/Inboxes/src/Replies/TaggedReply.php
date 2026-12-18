<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Replies;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Dto\TaggedReplyParts;
use Domain\Core\Inboxes\Dto\TaggedReplyWords;

/**
 * Reads the reply command at the start of an agent's final words or of any line in them, ![reply:inbox=I,message=N] and
 * one space or line break, and gives the message each answers with the words after it, up to the next command.
 */
final readonly class TaggedReply
{
    /**
     * The opening of the command.
     */
    private const string OPENING = '![reply:';

    /**
     * A canonical uppercase ULID.
     */
    private const string INBOX_PATTERN = '/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/';

    /**
     * A positive number without leading zeros.
     */
    private const string NUMBER_PATTERN = '/\A[1-9][0-9]*\z/';

    /**
     * A value of unreserved bytes and percent escapes.
     */
    private const string VALUE_PATTERN = '/\A(?:[A-Za-z0-9\-._~]|%[0-9A-Fa-f]{2})+\z/';

    /**
     * The words before the first command that opens a line, and each answer after one; a command that is not written
     * exactly stays words of the part before it.
     */
    public function partsOf(string $words): TaggedReplyParts
    {
        $lead = '';
        $replies = [];

        foreach ($this->piecesOf($words) as $piece) {
            $reply = $this->read($piece);

            if ($reply->isDefined()) {
                $replies[] = $reply->get();
            } elseif ($replies === []) {
                $lead .= $piece;
            } else {
                $replies[] = $this->extended(array_pop($replies), $piece);
            }
        }

        return TaggedReplyParts::from(['lead' => $lead, 'replies' => $replies]);
    }

    /**
     * The message the words answer and the answer itself; none when the words do not open with the command.
     *
     * @param  string  $words
     * @return Option<TaggedReplyWords>
     */
    public function read(string $words): Option
    {
        if (! str_starts_with($words, self::OPENING)) {
            return None::create();
        }

        $close = strpos($words, ']');

        if ($close === false) {
            return None::create();
        }

        $start = strlen(self::OPENING);
        $inside = substr($words, $start, $close - $start);
        $rest = substr($words, $close + 1);
        $parameters = $this->parametersOf($inside);

        return $parameters->flatMap(fn (array $values): Option => $this->replyOf($values, $rest, $words));
    }

    /**
     * The two named values of the command, decoded; none for a missing, repeated, extra or badly written one.
     *
     * @param  string  $text
     * @return Option<array{inbox: string, message: string}>
     */
    private function parametersOf(string $text): Option
    {
        $values = [];

        foreach (explode(',', $text) as $pair) {
            $parts = explode('=', $pair, 2);
            $isPair = count($parts) === 2;

            if (! $isPair || ! in_array($parts[0], ['inbox', 'message'], true) || isset($values[$parts[0]])) {
                return None::create();
            }

            $decoded = $this->decodedOf($parts[1]);

            if ($decoded->isEmpty()) {
                return None::create();
            }

            $values[$parts[0]] = $decoded->get();
        }

        if (! isset($values['inbox'], $values['message'])) {
            return None::create();
        }

        $named = [
            'inbox' => $values['inbox'],
            'message' => $values['message'],
        ];

        return Some::create($named);
    }

    /**
     * The value with its percent escapes decoded once; none when it holds another byte or does not decode to UTF-8.
     *
     * @param  string  $value
     * @return Option<string>
     */
    private function decodedOf(string $value): Option
    {
        if (preg_match(self::VALUE_PATTERN, $value) !== 1) {
            return None::create();
        }

        return Option::fromValue(rawurldecode($value))->filter(static fn (string $text): bool => mb_check_encoding($text, 'UTF-8'));
    }

    /**
     * The reply when both values are well formed and one space or line break leads to an answer that is not blank.
     *
     * @param  array{inbox: string, message: string}  $values
     * @param  string  $rest
     * @param  string  $words
     * @return Option<TaggedReplyWords>
     */
    private function replyOf(array $values, string $rest, string $words): Option
    {
        $isInbox = preg_match(self::INBOX_PATTERN, $values['inbox']) === 1;
        $isNumber = preg_match(self::NUMBER_PATTERN, $values['message']) === 1;
        $isSeparated = str_starts_with($rest, ' ') || str_starts_with($rest, "\n");
        $body = substr($rest, 1);

        if (! $isInbox || ! $isNumber || ! $isSeparated || trim($body) === '') {
            return None::create();
        }

        $words = [
            'inboxId' => strtolower($values['inbox']),
            'messageNumber' => (int) $values['message'],
            'body' => $body,
            'written' => $words,
        ];

        return Some::create(TaggedReplyWords::from($words));
    }

    /**
     * The words cut before each line that opens with the command; the first piece holds what stands before the first.
     *
     * @param  string  $words
     * @return list<string>
     */
    private function piecesOf(string $words): array
    {
        $opening = preg_quote(self::OPENING, '/');

        return preg_split('/(?<=\n)(?='.$opening.')/', $words) ?: [$words];
    }

    /**
     * The answer with the piece that follows it, which opens with a command not written exactly.
     */
    private function extended(TaggedReplyWords $reply, string $piece): TaggedReplyWords
    {
        $values = [
            'inboxId' => $reply->inboxId,
            'messageNumber' => $reply->messageNumber,
            'body' => $reply->body.$piece,
            'written' => $reply->written.$piece,
        ];

        return TaggedReplyWords::from($values);
    }
}
