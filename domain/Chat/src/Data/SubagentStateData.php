<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Core\Agents\Enums\SubagentStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How a subagent of the chat's agent is doing now, and what it runs on.
 */
#[TypeScript]
final class SubagentStateData extends JournalData
{
    /**
     * @param  string  $agentId
     * @param  SubagentStatus  $status
     * @param  string  $label  that it starts or works, or how it ended
     * @param  string  $facts  its driver, its account, its model and how hard that thinks
     * @param  Option<string>  $title  a few words for its work
     * @param  Option<string>  $workingSince  when it started, for one that works now
     * @param  MenuReferenceData  $menu
     * @param  bool  $isDismissed
     */
    public function __construct(
        #[Ulid]
        public readonly string $agentId,
        public readonly SubagentStatus $status,
        public readonly string $label,
        public readonly string $facts,
        public readonly Option $title,
        public readonly Option $workingSince,
        public readonly MenuReferenceData $menu,
        public readonly bool $isDismissed,
    ) {}
}
