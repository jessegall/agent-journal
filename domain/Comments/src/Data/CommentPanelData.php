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
}
