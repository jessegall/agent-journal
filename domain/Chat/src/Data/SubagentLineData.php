<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Carbon\CarbonImmutable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Something a subagent and the agent that started it wrote each other, as its view shows it.
 */
#[TypeScript]
final class SubagentLineData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly string $writer,
        public readonly bool $isBySubagent,
        public readonly string $html,
        public readonly CarbonImmutable $writtenAt,
    ) {}
}
