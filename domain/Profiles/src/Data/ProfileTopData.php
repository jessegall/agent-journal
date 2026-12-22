<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The top of a profile's page: its name and brief, its number, and how many agents work by it.
 */
#[TypeScript]
final class ProfileTopData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $brief,
        public readonly string $meta,
        public readonly string $agentsLabel,
        public readonly string $agentsHref,
    ) {}
}
