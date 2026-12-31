<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Core\Agents\Enums\WorkStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How a child agent of the chat's agent is doing now, and what it runs on.
 */
#[TypeScript]
final class StartedAgentStateData extends JournalData
{
    /**
     * @param  string  $agentId
     * @param  WorkStatus  $status
     * @param  string  $label  that it starts or works, or how it ended
     * @param  string  $facts  its driver, its account, its model and how hard that thinks
     * @param  Option<string>  $title  a few words for its work
     * @param  Option<string>  $workingSince  when it started, for one that works now
     * @param  MenuReferenceData  $menu
     * @param  bool  $isDismissed
     * @param  Option<string>  $labelHref  where the label leads: the agent it names as waited for
     */
    public function __construct(
        #[Ulid]
        public readonly string $agentId,
        public readonly WorkStatus $status,
        public readonly string $label,
        public readonly string $facts,
        public readonly Option $title,
        public readonly Option $workingSince,
        public readonly MenuReferenceData $menu,
        public readonly bool $isDismissed,
        public readonly Option $labelHref,
    ) {}
}
