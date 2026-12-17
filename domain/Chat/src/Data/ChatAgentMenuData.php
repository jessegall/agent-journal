<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Http\Screens\Data\ChildScreenTabData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The menu of a chat's agent in the chat's bar: the agent, and the panels that open beside the chat, by their position.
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
     * The heading of the panels in the menu.
     */
    #[Computed]
    public string $panelsLabel {
        get => __('chat.agent_bar.panels_label');
    }

    /**
     * @param  ChatAgentData  $agent
     * @param  list<ChildScreenTabData>  $panels
     */
    public function __construct(
        public readonly ChatAgentData $agent,
        #[DataCollectionOf(ChildScreenTabData::class)]
        public readonly array $panels,
    ) {}
}
