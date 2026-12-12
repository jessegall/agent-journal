<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Http\Enums\Icon;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A panel the chat page opens beside the conversation: the prop it shows, its button and the text shown while it is empty.
 */
#[TypeScript]
final class ChatPanelData extends Data
{
    public function __construct(
        public readonly string $property,
        public readonly string $label,
        public readonly Icon $icon,
        public readonly string $emptyText,
        public readonly string $emptyLine,
    ) {}
}
