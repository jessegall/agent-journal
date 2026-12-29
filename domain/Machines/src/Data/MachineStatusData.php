<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Enums\StateTone;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Whether a right of a machine is up, since when and from where.
 */
#[TypeScript]
final class MachineStatusData extends JournalData
{
    /**
     * @param  string  $label
     * @param  StateTone  $tone
     * @param  Option<string>  $since
     * @param  Option<string>  $from
     */
    public function __construct(
        public readonly string $label,
        public readonly StateTone $tone,
        public readonly Option $since,
        public readonly Option $from,
    ) {}
}
