<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The comments beside a text, each talk oldest first, and where a new one is sent.
 */
#[TypeScript]
final class CommentPanelData extends JournalData
{
    /**
     * @param  list<PanelCommentData>  $comments
     * @param  string  $sendHref
     */
    public function __construct(
        #[DataCollectionOf(PanelCommentData::class)]
        public readonly array $comments,
        public readonly string $sendHref,
    ) {}

    /**
     * How many talks are not dealt with, each with its replies counted as one.
     */
    public function talkCount(): int
    {
        return count(array_filter($this->comments, static fn (PanelCommentData $one): bool => $one->startsOpenTalk()));
    }
}
