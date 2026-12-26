<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Replies;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts;
use Domain\Core\Inboxes\Dto\TaggedReplyBody;
use Domain\Core\Inboxes\Dto\TaggedReplyText;
use Illuminate\Support\Str;
use Override;

/**
 * Reads the reply command at the start of an agent's final words or of any line in them, ![reply:inbox=I,message=M],
 * and gives the message each answers with the words after it, up to the next command.
 */
final readonly class TaggedReply implements Contracts\TaggedReply
{
    /**
     * The opening of the command.
     */
    private const string OPENING = '![reply:';

    /**
     * A value of unreserved bytes and percent escapes.
     */
    private const string VALUE_PATTERN = '/\A(?:[A-Za-z0-9\-._~]|%[0-9A-Fa-f]{2})+\z/';

    /**
     * A command with words after it on its line.
     */
    private const string COMMAND_PATTERN = '/\A!\[reply:[^\]\n]*\][ \t]*(?=\S)/';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function textOf(string $words): TaggedReplyText
    {
        $pieces = array_map($this->withoutBrokenCommand(...), $this->piecesOf($words));
        $first = array_find_key($pieces, $this->opensWithCommand(...)) ?? count($pieces);

        $lead = implode(array_slice($pieces, 0, $first));
        $replies = $this->repliesIn(array_slice($pieces, $first));

        return new TaggedReplyText($lead, self::joinedByMessage($replies));
    }

    /**
     * The answers with those to the same message as one, as a message gets one reply of a turn.
     *
     * @param  list<TaggedReplyBody>  $replies
     * @return list<TaggedReplyBody>
     */
    private static function joinedByMessage(array $replies): array
    {
        $joined = [];

        foreach ($replies as $reply) {
            $index = array_find_key($joined, $reply->answersWith(...));

            if ($index === null) {
                $joined[] = $reply;

                continue;
            }

            $joined[$index] = $joined[$index]->above($reply);
        }

        return $joined;
    }

    /**
     * The piece without the command it opens with, when that names no message; unchanged for any other piece.
     */
    private function withoutBrokenCommand(string $piece): string
    {
        if ($this->opensWithCommand($piece) || ! Str::isMatch(self::COMMAND_PATTERN, $piece)) {
            return $piece;
        }

        return ltrim(Str::after($piece, ']'), " \t");
    }

    /**
     * Whether the piece opens with a command.
     */
    private function opensWithCommand(string $piece): bool
    {
        return $this->read($piece)->isDefined();
    }

    /**
     * Each answer in the pieces, the first of which opens with a command; a piece without one belongs to the answer before it.
     *
     * @param  list<string>  $pieces
     * @return list<TaggedReplyBody>
     */
    private function repliesIn(array $pieces): array
    {
        $replies = [];

        foreach ($pieces as $piece) {
            $reply = $this->read($piece);

            if ($reply->isEmpty()) {
                $replies[] = array_pop($replies)->followedBy($piece);

                continue;
            }

            $replies[] = $reply->get();
        }

        return $replies;
    }

    /**
     * The message the words answer and the answer itself; none when the words do not open with the command.
     *
     * @param  string  $words
     * @return Option<TaggedReplyBody>
     */
    public function read(string $words): Option
    {
        $close = strpos($words, ']');

        if ($close === false || ! str_starts_with($words, self::OPENING)) {
            return None::create();
        }

        $start = strlen(self::OPENING);
        $inside = substr($words, $start, $close - $start);
        $rest = substr($words, $close + 1);

        return $this->parametersOf($inside)->flatMap($this->replyOf(?, $rest));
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
            $valuesOfPair = explode('=', $pair, 2);
            $isParameter = count($valuesOfPair) === 2 && in_array($valuesOfPair[0], ['inbox', 'message'], true);

            if (! $isParameter || isset($values[$valuesOfPair[0]])) {
                return None::create();
            }

            $decoded = $this->decodedOf($valuesOfPair[1]);

            if ($decoded->isEmpty()) {
                return None::create();
            }

            $values[$valuesOfPair[0]] = $decoded->get();
        }

        if (! isset($values['inbox'], $values['message'])) {
            return None::create();
        }

        return Some::create([
            'inbox' => $values['inbox'],
            'message' => $values['message'],
        ]);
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

        return Option::fromValue(rawurldecode($value))->filter(mb_check_encoding(?, 'UTF-8'));
    }

    /**
     * The reply when both values are well formed and the answer is not blank. One space or line break before the answer
     * belongs to the command.
     *
     * @param  array{inbox: string, message: string}  $values
     * @param  string  $rest
     * @return Option<TaggedReplyBody>
     */
    private function replyOf(array $values, string $rest): Option
    {
        $namesMessage = Str::isUlid($values['inbox']) && Str::isUlid($values['message']);

        if (! $namesMessage || Option::fromValue(trim($rest))->isEmpty()) {
            return None::create();
        }

        $body = Str::chopStart($rest, [' ', "\n"]);

        return Some::create(new TaggedReplyBody(strtolower($values['inbox']), strtolower($values['message']), $body));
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
}
