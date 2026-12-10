<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Drafts;

use App\Deprecated\Http\Drafts\Exceptions\DraftReplyMissing;

/**
 * The answers to a guided draft's three questions, each trimmed; an empty or missing answer is refused, never filled
 * in.
 *
 * @deprecated
 */
final readonly class DraftReply
{
    public const int QUESTION_COUNT = 3;

    /**
     * @param  list<string>  $replies
     *
     * @throws DraftReplyMissing
     */
    public static function of(array $replies): self
    {
        $trimmedReplies = array_map(trim(...), $replies);
        $trimmed = array_pad($trimmedReplies, self::QUESTION_COUNT, '');

        foreach (range(1, self::QUESTION_COUNT) as $number) {
            if (self::isBlankLine($trimmed, $number)) {
                throw DraftReplyMissing::forQuestion($number);
            }
        }

        return new self($trimmed);
    }

    /**
     * @param  list<string>  $replies
     */
    private function __construct(public array $replies) {}

    /**
     * The answer to the question of this number, counted from one.
     */
    public function to(int $number): string
    {
        return $this->replies[$number - 1];
    }

    /**
     * The first answer, cut to at most this many characters, such as a draft's title.
     */
    public function firstReplyCutTo(int $limit): string
    {
        return mb_substr($this->to(1), 0, $limit);
    }

    /** @param  array<array-key, mixed>  $trimmed */
    private static function isBlankLine(array $trimmed, int $number): bool
    {
        return $trimmed[$number - 1] === '';
    }
}
