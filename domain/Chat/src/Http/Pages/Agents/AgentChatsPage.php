<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Agents;

use App\Agents\Contracts\AgentRecordList;
use App\Deprecated\Http\Layouts\Agents\AgentRecordsPageLayout;
use Domain\Chat\Http\Support\AgentChatsList;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent's Chats tab, which the Chat domain adds to every agent's page.
 *
 * @deprecated
 */
#[TypeScript]
final class AgentChatsPage extends AgentRecordsPageLayout
{
    public const string ROUTE = 'agents.chats';

    public static function route(): string
    {
        return self::ROUTE;
    }

    public static function position(): int
    {
        return 20;
    }

    public static function key(): string
    {
        return AgentChatsList::KEY;
    }

    public static function label(): string
    {
        return AgentChatsList::LABEL;
    }

    /** @return class-string<AgentRecordList> */
    public static function recordListType(): string
    {
        return AgentChatsList::class;
    }
}
