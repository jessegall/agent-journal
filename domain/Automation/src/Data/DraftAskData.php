<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a draft is left to the agent of its chat, and the chat that opens beside it.
 */
#[TypeScript]
final class DraftAskData extends JournalData
{
    public function __construct(
        public readonly string $href,
        #[Ulid]
        public readonly string $inboxId,
    ) {}
}
