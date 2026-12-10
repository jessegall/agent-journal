<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Agents;

use App\Agents\Contracts\AgentRecordList;
use App\Http\Layouts\Agents\AgentRecordsPageLayout;
use Domain\Tasks\Http\Support\AgentTasksList;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent's Tasks tab, which the Tasks domain adds to every agent's page.
 *
 * @deprecated
 */
#[TypeScript]
final class AgentTasksPage extends AgentRecordsPageLayout
{
    public const string ROUTE = 'agents.tasks';

    public static function route(): string
    {
        return self::ROUTE;
    }

    public static function position(): int
    {
        return 10;
    }

    public static function key(): string
    {
        return AgentTasksList::KEY;
    }

    public static function label(): string
    {
        return AgentTasksList::LABEL;
    }

    /** @return class-string<AgentRecordList> */
    public static function recordListType(): string
    {
        return AgentTasksList::class;
    }
}
