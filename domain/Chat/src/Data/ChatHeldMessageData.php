<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A message from elsewhere no agent answers before the user lets it, with the action that does.
 */
#[TypeScript]
final class ChatHeldMessageData extends JournalData
{
    public function __construct(
        #[Ulid]
        public readonly string $messageId,
        public readonly PageActionData $answer,
    ) {}
}
