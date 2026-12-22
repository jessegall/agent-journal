<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * When a check run was queued, when a worker took it and when it ended.
 */
#[TypeScript]
final class PluginRunTimesData extends JournalData
{
    /**
     * @param  CarbonImmutable  $queuedAt
     * @param  Option<string>  $startedAt
     * @param  Option<string>  $endedAt
     */
    public function __construct(
        public readonly CarbonImmutable $queuedAt,
        public readonly Option $startedAt,
        public readonly Option $endedAt,
    ) {}
}
