<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support;

use App\Deprecated\Support\ShareRecordCard;

/**
 * One record a shared page lists: a linked record to go on to, or an owned child such as a comment with its excerpt
 * and quote.
 *
 * @deprecated
 */
final readonly class SharedPageItem
{
    public function __construct(
        public string $type,
        public string $id,
        public string $title,
        public string|null $excerpt = null,
        public string|null $quote = null,
    ) {}

    public static function fromCard(ShareRecordCard $card): self
    {
        return new self($card->record->type, $card->record->id, $card->title, $card->excerpt, $card->quote);
    }
}
