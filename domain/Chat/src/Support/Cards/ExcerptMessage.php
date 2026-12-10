<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Cards;

use DateTimeImmutable;
use DateTimeInterface;
use Domain\Chat\Exceptions\DockCardInvalid;
use JsonSerializable;

/**
 * One message in a messages excerpt: who wrote it, when, and the start of its text as plain words.
 *
 * @deprecated
 */
final readonly class ExcerptMessage implements JsonSerializable
{
    public const int PREVIEW_CHARACTER_LIMIT = 280;

    public function __construct(public string $speaker, public DateTimeImmutable $sentAt, public string $preview)
    {
        if ($this->exceedsPreviewLength($preview)) {
            throw DockCardInvalid::tooMuchText($speaker, self::PREVIEW_CHARACTER_LIMIT);
        }
    }

    public function jsonSerialize(): mixed
    {
        return [
            'speaker' => $this->speaker,
            'sentAt' => $this->sentAt->format(DateTimeInterface::ATOM),
            'preview' => $this->preview,
        ];
    }

    private function exceedsPreviewLength(string $preview): bool
    {
        return mb_strlen($preview) > self::PREVIEW_CHARACTER_LIMIT;
    }
}
