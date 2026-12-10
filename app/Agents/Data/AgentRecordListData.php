<?php

declare(strict_types=1);

namespace App\Agents\Data;

use App\Agents\Contracts\AgentRecordList;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One list tab of an agent's page: its key, name, empty notice and how many records it holds.
 *
 * @deprecated
 */
#[TypeScript]
final class AgentRecordListData extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $emptyNotice,
        public readonly int $count,
        public readonly string $changeEvent,
    ) {}

    public static function ofAgent(AgentRecordList $list, string $agentId): self
    {
        $count = $list->countOf($agentId);

        return new self($list->key(), $list->label(), $list->emptyNotice(), $count, $list->changeEvent());
    }
}
