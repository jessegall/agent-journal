<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The top of a profile's page: its name, its line and brief, and how many agents work by it.
 */
#[TypeScript]
final class ProfileTopData extends JournalData
{
    /**
     * @param  string  $name
     * @param  Option<string>  $description
     * @param  string  $brief
     * @param  string  $briefHtml
     * @param  string  $agentsLabel
     * @param  Option<string>  $broughtBy  what brought the profile, in words; none for one of the journal or a user
     */
    public function __construct(
        public readonly string $name,
        public readonly Option $description,
        public readonly string $brief,
        public readonly string $briefHtml,
        public readonly string $agentsLabel,
        public readonly Option $broughtBy,
    ) {}
}
