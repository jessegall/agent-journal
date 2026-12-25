<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use App\Http\Enums\StateTone;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Something that uses the public address of the journal, with whether it works now.
 */
#[TypeScript]
final class AddressUseData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $line,
        public readonly string $state,
        public readonly StateTone $tone,
    ) {}
}
