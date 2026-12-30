<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Replies;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts;
use Domain\Core\Inboxes\Dto\TaggedPiece;
use Domain\Core\Inboxes\Dto\TaggedReplyBody;
use Domain\Core\Inboxes\Dto\TaggedReplyText;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Str;
use Override;

/**
 * Reads the reply command at the start of any line of an agent's words outside code, ![reply:inbox=I,message=M], and
 * gives where each goes with the words after it, up to ![end], the next command or the end.
 */
#[Scoped]
final readonly class TaggedReply implements Contracts\TaggedReply
{
    /**
     * The opening of the command.
     */
    private const string OPENING = '![reply:';

    /**
     * The line that ends the words of a command.
     */
    private const string END = '![end]';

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
        $leadPieces = [];
        $afterPieces = [];
        $replies = [];
        $isBlockOpen = false;

        foreach ($this->withTagsMovedDown($this->piecesOf($words)) as $piece) {
            $reply = $this->read($piece->text);

            if ($reply->isDefined()) {
                $replies[] = $this->replyIn($piece, $reply->get());

                $isBlockOpen = ! $piece->isEnded;

                continue;
            }

            $plain = $this->withoutBrokenCommand($piece->text);

            if ($isBlockOpen) {
                $replies[] = array_pop($replies)->followedBy($plain);
            } elseif ($replies === []) {
                $leadPieces[] = $plain;
            } else {
                $afterPieces[] = $plain;
            }
        }

        $after = implode($afterPieces);
        $lead = implode($leadPieces);

        return new TaggedReplyText($lead, self::joinedByMessage($replies), Option::fromValue($after));
    }

    /**
     * The pieces with a tag that stands right above a command moved to the words of that command.
     *
     * @param  list<TaggedPiece>  $pieces
     * @return list<TaggedPiece>
     */
    private function withTagsMovedDown(array $pieces): array
    {
        $tag = new ImportantTag();

        foreach (array_keys($pieces) as $index) {
            $next = $index + 1;

            if (! isset($pieces[$next]) || $pieces[$index]->isEnded || $this->read($pieces[$next]->text)->isEmpty()) {
                continue;
            }

            foreach ($tag->beforeClosing($pieces[$index]->text) as $rest) {
                $pieces[$index] = new TaggedPiece($rest);
                $pieces[$next] = new TaggedPiece($pieces[$next]->text, $pieces[$next]->isEnded, isImportant: true);
            }
        }

        return array_values($pieces);
    }

    /**
     * The reply the piece holds, as its end and the tag above it leave it.
     */
    private function replyIn(TaggedPiece $piece, TaggedReplyBody $reply): TaggedReplyBody
    {
        $ended = $piece->isEnded ? $reply->ended() : $reply;

        if ($piece->isImportant) {
            return $ended->calledImportant();
        }

        return $ended;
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
        if (! Str::isMatch(self::COMMAND_PATTERN, $piece)) {
            return $piece;
        }

        return ltrim(Str::after($piece, ']'), " \t");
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
     * The named values of the command, decoded; none without an inbox, and for a repeated, extra or badly written one.
     *
     * @param  string  $text
     * @return Option<array{inbox: string, message?: string}>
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

        if (! isset($values['inbox'])) {
            return None::create();
        }

        return Some::create($values);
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
     * The reply when the values are well formed and the answer is not blank. One space or line break before the answer
     * belongs to the command.
     *
     * @param  array{inbox: string, message?: string}  $values
     * @param  string  $rest
     * @return Option<TaggedReplyBody>
     */
    private function replyOf(array $values, string $rest): Option
    {
        $messageId = Option::fromArraysValue($values, 'message')->map(strtolower(...));
        $namesRecords = Str::isUlid($values['inbox']) && $messageId->filterNot(Str::isUlid(...))->isEmpty();

        if (! $namesRecords || Option::fromValue(trim($rest))->isEmpty()) {
            return None::create();
        }

        $body = Str::chopStart($rest, [' ', "\n"]);

        return Some::create(new TaggedReplyBody(strtolower($values['inbox']), $messageId, $body));
    }

    /**
     * The words cut at each line that opens with the command and at each line that ends a block, both outside code blocks.
     *
     * @param  string  $words
     * @return list<TaggedPiece>
     */
    private function piecesOf(string $words): array
    {
        $pieces = [];
        $text = '';
        $fence = new CodeFence();

        $lines = preg_split('/(?<=\n)/', $words) ?: [$words];

        foreach ($lines as $line) {
            if ($fence->takes($line)) {
                $text .= $line;

                continue;
            }

            if (Option::fromValue($text)->isDefined() && str_starts_with($line, self::OPENING)) {
                $pieces[] = new TaggedPiece($text);

                $text = '';
            }

            if (rtrim($line) === self::END && $this->read($text)->isDefined()) {
                $pieces[] = new TaggedPiece($text, isEnded: true);

                $text = '';

                continue;
            }

            $text .= $line;
        }

        if (Option::fromValue($text)->isEmpty()) {
            return $pieces;
        }

        return [...$pieces, new TaggedPiece($text)];
    }
}
