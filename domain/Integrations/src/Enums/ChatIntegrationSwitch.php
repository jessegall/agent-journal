<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What the switch of an integration does in a chat: a described service takes every action without asking, and a GitHub
 * account is the one the agents of the chat work with.
 */
enum ChatIntegrationSwitch
{
    use ComparesSelf;

    case AllowAll;
    case UseGithub;

    /**
     * The words beside the switch.
     */
    public function label(): string
    {
        return match ($this) {
            self::AllowAll => __('integrations.frontend.chat_panel.allow_all'),
            self::UseGithub => __('integrations.frontend.chat_panel.use_here'),
        };
    }

    /**
     * The route the switch goes to: it turns off what is on, and on what is off.
     */
    public function routeFrom(bool $isOn): string
    {
        return match ([$this, $isOn]) {
            [self::AllowAll, false] => 'chats.integrations.allow',
            [self::AllowAll, true] => 'chats.integrations.stop',
            [self::UseGithub, false] => 'chats.integrations.github.use',
            [self::UseGithub, true] => 'chats.integrations.github.leave',
        };
    }
}
