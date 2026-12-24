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
     * The route that turns it on.
     */
    public function onRoute(): string
    {
        return match ($this) {
            self::AllowAll => 'chats.integrations.allow',
            self::UseGithub => 'chats.integrations.github.use',
        };
    }

    /**
     * The route that turns it off.
     */
    public function offRoute(): string
    {
        return match ($this) {
            self::AllowAll => 'chats.integrations.stop',
            self::UseGithub => 'chats.integrations.github.leave',
        };
    }
}
