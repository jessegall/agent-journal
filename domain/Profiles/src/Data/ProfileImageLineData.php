<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\ReaderStateData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The image a profile's agents start in, as one line: its toolkits, its build state and where its toolkits are chosen.
 */
#[TypeScript]
final class ProfileImageLineData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly ReaderStateData $state,
        public readonly string $toolkitsHref,
    ) {}
}
