<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One container of the agent daemon on the Services page: its name, what it is for and whose it is, its state and when
 * it was made, and the address of its log.
 */
#[TypeScript]
final class AgentContainerItemData extends JournalData
{
    /**
     * @param  string  $container
     * @param  string  $purpose
     * @param  bool  $isRunning
     * @param  string  $statusLabel
     * @param  string  $createdAt
     * @param  string  $logHref
     * @param  Option<string>  $owner  the name of the agent whose program it runs; none for a container of no agent
     */
    public function __construct(
        public readonly string $container,
        public readonly string $purpose,
        public readonly bool $isRunning,
        public readonly string $statusLabel,
        public readonly string $createdAt,
        public readonly string $logHref,
        public readonly Option $owner = new None(),
    ) {}
}
