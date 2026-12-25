<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Enums\StateTone;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Something that uses the public address of the journal, with whether it works now.
 */
#[TypeScript]
final class AddressUseData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $line
     * @param  string  $state
     * @param  StateTone  $tone
     * @param  Option<string>  $endsAt  when it ends for good; none while it works
     */
    public function __construct(
        public readonly string $name,
        public readonly string $line,
        public readonly string $state,
        public readonly StateTone $tone,
        public readonly Option $endsAt = new None(),
    ) {}
}
