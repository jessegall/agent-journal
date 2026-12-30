<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A notice above the machines, with where it leads.
 */
#[TypeScript]
final class MachineNoticeData extends JournalData
{
    public function __construct(
        public readonly string $text,
        public readonly string $href,
    ) {}
}
