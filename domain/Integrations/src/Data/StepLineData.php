<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Domain\Integrations\Enums\StepStatus;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One step of a piece of work a waiting screen shows, with where it stands.
 */
#[TypeScript]
final class StepLineData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly StepStatus $status,
    ) {}
}
