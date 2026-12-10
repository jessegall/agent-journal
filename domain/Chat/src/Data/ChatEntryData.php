<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Carbon\CarbonImmutable;
use Domain\Chat\Enums\AuthorType;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Support\Wire\EncodedCard;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\Optional as TypeScriptOptional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Spatie\TypeScriptTransformer\References\CustomReference;

/**
 * One entry of a chat window: what it is, the group it is drawn in, who wrote it, and its source as that type shows
 * it. An event carries the card of the record it shows.
 *
 * @deprecated
 */
#[TypeScript]
final class ChatEntryData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly ChatMessageType $type,
        public readonly int $groupNumber,
        public readonly string $author,
        public readonly AuthorType $authorType,
        public readonly string|null $authorLabel,
        public readonly CarbonImmutable $createdAt,
        public readonly MessageEntryData|Optional $message = new Optional(),
        public readonly QuestionEntryData|Optional $question = new Optional(),
        #[TypeScriptOptional, LiteralTypeScriptType(
            '%DockCardEnvelope%',
            references: ['DockCardEnvelope' => new CustomReference('docking', 'DockCardEnvelope')],
        )]
        public readonly EncodedCard|Optional $event = new Optional(),
    ) {}
}
