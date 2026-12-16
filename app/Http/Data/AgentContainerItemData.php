<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One container of the agent daemon on the Services page: its name, what it is for and whose it is, its state and when
 * it was made, and the address of its log.
 */
#[TypeScript]
final class AgentContainerItemData extends JournalData
{
    public function __construct(
        public readonly string $container,
        public readonly string $purpose,
        public readonly string $owner,
        public readonly bool $isRunning,
        public readonly string $statusLabel,
        public readonly string $createdAt,
        public readonly string $logHref,
    ) {}
}
