<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One check run in the list of a project's last checks: its outcome, when it was started, by whom, and how much it reads.
 */
#[TypeScript]
final class PluginRunLineData extends JournalData
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly StateLabelData $state,
        public readonly CarbonImmutable $at,
        public readonly string $by,
        public readonly string $reach,
        public readonly string $href,
    ) {}
}
