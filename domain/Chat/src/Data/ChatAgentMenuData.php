<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The menu of a chat's agent below its message box: the agent with its driver, model and effort, its own menu, and the
 * profile it works by.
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

    public function __construct(
        public readonly ChatAgentData $agent,
        public readonly ChatAgentProfileData $profile,
    ) {}
}
