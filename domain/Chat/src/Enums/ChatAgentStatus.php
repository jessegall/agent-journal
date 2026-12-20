<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How the agent of a chat is, as the chat's tab and its list item show it.
 */
#[TypeScript]
enum ChatAgentStatus: string
{
    use ComparesSelf;

    case Working = 'working';
    case Idle = 'idle';
    case Offline = 'offline';

    /**
     * What the chat says of it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Working => __('chat.agent_bar.working_label'),
            self::Idle => __('chat.agent_bar.idle'),
            self::Offline => __('chat.agent_bar.offline'),
        };
    }
}
