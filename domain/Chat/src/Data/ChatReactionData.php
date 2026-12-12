<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One reaction under a chat message: its emoji, how many gave it, and whether the viewer did.
 */
#[TypeScript]
final class ChatReactionData extends JournalData
{
    public function __construct(
        public readonly string $reaction,
        public readonly int $count,
        public readonly bool $isViewers,
    ) {}
}
