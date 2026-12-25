<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the agents of an inbox do now, below their newest box in a chat.
 */
#[TypeScript]
final class AgentMessageStateData extends JournalData
{
    /**
     * @param  string  $inboxId  the inbox the agents write in
     * @param  bool  $isWorking
     * @param  string  $label
     */
    public function __construct(
        #[Ulid]
        public readonly string $inboxId,
        public readonly bool $isWorking,
        public readonly string $label,
    ) {}
}
