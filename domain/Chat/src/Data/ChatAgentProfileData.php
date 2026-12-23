<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The profile of a chat's agent as its menu shows it: chosen once, so it opens the profile and offers no other.
 */
#[TypeScript]
final class ChatAgentProfileData extends JournalData
{
    /**
     * @param  string  $name  the name of the profile, or that the agent has none
     * @param  Option<string>  $line  what it gives the agent
     * @param  Option<string>  $href  the page of the profile
     */
    public function __construct(
        public readonly string $name,
        public readonly Option $line,
        public readonly Option $href,
    ) {}
}
