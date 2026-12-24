<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Enums\Icon;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A line about a chat's agent at the top of its menu, which opens a page and offers no choice.
 */
#[TypeScript]
final class AgentMenuHeadingData extends JournalData
{
    /**
     * @param  Icon  $icon
     * @param  string  $label  what the line is about
     * @param  string  $name  what the agent has, or that it has none
     * @param  Option<string>  $line  what that gives the agent
     * @param  Option<string>  $href  its page
     */
    public function __construct(
        public readonly Icon $icon,
        public readonly string $label,
        public readonly string $name,
        public readonly Option $line,
        public readonly Option $href,
    ) {}
}
