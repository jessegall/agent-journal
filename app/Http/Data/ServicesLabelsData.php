<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Http\Data\Builders\ServicesLabelsDataBuilder;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The words of the Services section: its tabs, the heads of its columns, its empty state and its log.
 */
#[TypeScript]
#[Buildable]
final class ServicesLabelsData extends JournalData
{
    use ServicesLabelsDataBuilder;

    public function __construct(
        public readonly string $engineTab,
        public readonly string $agentsTab,
        public readonly string $service,
        public readonly string $status,
        public readonly string $health,
        public readonly string $since,
        public readonly string $restarts,
        public readonly string $cpu,
        public readonly string $memory,
        public readonly string $container,
        public readonly string $purpose,
        public readonly string $reported,
        public readonly string $notReported,
        public readonly string $noAgentsTitle,
        public readonly string $noAgentsText,
        public readonly string $copyLog,
        public readonly string $emptyLog,
    ) {}
}
