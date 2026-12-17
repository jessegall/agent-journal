<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Replies;

use Domain\Core\Inboxes\Dto\TaggedReplyWords;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Reads the reply command at the very start of an agent's final words, ![reply:inbox=I,message=N] and one space or line
 * break, and gives the message it answers with the words after it; none for any words that do not open with it exactly.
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
     * The message the words answer and the answer itself; none when the words do not open with the command.
     *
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

        return $parameters->flatMap(fn (array $values): Option => $this->replyOf($values, $rest));
    }

    /**
     * The two named values of the command, decoded; none for a missing, repeated, extra or badly written one.
     *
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
     * @return Option<TaggedReplyWords>
     */
    private function replyOf(array $values, string $rest): Option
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
        ];

        return Some::create(TaggedReplyWords::from($words));
    }
}
