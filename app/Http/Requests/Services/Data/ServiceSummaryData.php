<?php

declare(strict_types=1);

namespace App\Http\Requests\Services\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Services section at a glance: each group's count, how many engine services are down, when the updater last
 * observed the engine, and the machine's usage; it holds no service itself.
 *
 * @deprecated
 */
#[TypeScript]
final class ServiceSummaryData extends Data
{
    public function __construct(
        public readonly ServiceCountData $engine,
        public readonly ServiceCountData $agents,
        public readonly int $engineDown,
        public readonly string|null $observedAt,
        public readonly MachineUsage|null $machine,
    ) {}
}
