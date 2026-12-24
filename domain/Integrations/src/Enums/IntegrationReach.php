<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where the agents that may use an integration work: in one chat, or in every chat of its owner.
 */
#[TypeScript]
enum IntegrationReach: string
{
    use ComparesSelf;

    case ThisChat = 'this_chat';
    case AllChats = 'all_chats';

    /**
     * The reach as a user reads it.
     */
    public function label(): string
    {
        return __("integrations.reach.{$this->value}");
    }

    /**
     * The one chat the integration is used in; none for every chat.
     *
     * @param  string  $inboxId
     * @return Option<string>
     */
    public function inboxOf(string $inboxId): Option
    {
        return Option::when($this->is(self::ThisChat), $inboxId);
    }
}
