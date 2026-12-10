<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Deprecated\Http\Pages\ListPage\Data\PageComponentData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The panel a child page of the chat opens next to the chat: the page's key, the agent it is about, its label and the
 * component that draws what the page sent.
 *
 * @deprecated
 */
#[TypeScript]
final class ChatPanelData extends Data
{
    public function __construct(
        public readonly string $key,
        #[Ulid]
        public readonly string $agentId,
        public readonly string $label,
        public readonly PageComponentData $component,
    ) {}
}
