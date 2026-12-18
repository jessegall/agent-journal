<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\Builders\EngineServiceItemDataBuilder;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One container of the journal's own services on the Services page: its name, what it does, its state and health,
 * when it started, how often it restarted and the address of its log.
 */
#[TypeScript]
#[Buildable]
final class EngineServiceItemData extends JournalData
{
    use EngineServiceItemDataBuilder;

    /**
     * @param  string  $container
     * @param  string  $name
     * @param  bool  $isRunning
     * @param  string  $statusLabel
     * @param  string  $startedAt
     * @param  int  $restarts
     * @param  string  $logHref
     * @param  Option<string>  $role  none for a service the journal does not know
     * @param  Option<string>  $health  none for a container without a health check
     * @param  Option<string>  $cpu  none while the updater reported no use
     * @param  Option<string>  $memory  none while the updater reported no use
     */
    public function __construct(
        public readonly string $container,
        public readonly string $name,
        public readonly bool $isRunning,
        public readonly string $statusLabel,
        public readonly string $startedAt,
        public readonly int $restarts,
        public readonly string $logHref,
        public readonly Option $role = new None(),
        public readonly Option $health = new None(),
        public readonly Option $cpu = new None(),
        public readonly Option $memory = new None(),
    ) {}
}
