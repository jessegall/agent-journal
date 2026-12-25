<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One of the last checks of a project that came to its end: when, and how many findings it had.
 */
#[TypeScript]
final class PluginCheckLineData extends JournalData
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly CarbonImmutable $at,
        public readonly int $count,
        public readonly string $href,
    ) {}
}
