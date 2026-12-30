<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Core\Agents\Data\AgentSwitchesData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The menu of a chat's agent below its message box: the agent with its driver, model and effort, its own menu, and
 * what other domains say of it.
 */
#[TypeScript]
final class ChatAgentMenuData extends JournalData
{
    /**
     * What the menu is called.
     */
    #[Computed]
    public string $label {
        get => __('chat.agent_bar.menu_label');
    }

    /**
     * @param  ChatAgentData  $agent
     * @param  list<AgentMenuHeadingData>  $headings  what other domains say of the agent
     * @param  Option<AgentSwitchesData>  $switches  what a user lets it do
     */
    public function __construct(
        public readonly ChatAgentData $agent,
        #[DataCollectionOf(AgentMenuHeadingData::class)]
        public readonly array $headings,
        #[WithCast(OptionCast::class, AgentSwitchesData::class)]
        public readonly Option $switches,
    ) {}
}
