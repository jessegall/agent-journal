<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents;

use App\Agents\Data\AgentRecordListData;
use App\Agents\Data\AgentSessionRowData;
use App\Http\Pages\ListPage\Data\ListPageRowData;
use App\Http\Pages\ListPage\Data\PageActionSetData;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The agent read beside the Agents list: who it is, the driver, model and effort it runs on now, its facts, its
 * session history and its subagents.
 */
#[TypeScript]
final class AgentReader extends Data
{
    /**
     * @param  list<AgentSessionRowData>  $sessions
     * @param  list<ListPageRowData>  $subagents
     * @param  list<AgentRecordListData>  $lists
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly bool $isRetired,
        #[Ulid]
        public readonly string|null $sessionId,
        public readonly string|null $sessionDriver,
        public readonly string|null $sessionDriverLabel,
        public readonly string|null $sessionModel,
        public readonly string|null $sessionEffort,
        public readonly string $project,
        public readonly string $profileKey,
        public readonly string|null $startedBy,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $lastWorkedAt,
        #[DataCollectionOf(AgentSessionRowData::class)]
        public readonly array $sessions,
        #[DataCollectionOf(ListPageRowData::class)]
        public readonly array $subagents,
        #[DataCollectionOf(AgentRecordListData::class)]
        public readonly array $lists,
        public readonly PageActionSetData $actions,
    ) {}
}
