<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents\Data;

use App\Http\Pages\ChildPages\Data\ChildPageTabData;
use App\Http\Pages\ListPage\Data\PageActionSetData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The chosen agent's header on every tab of its page: its name, whether it runs now, its actions and its tabs.
 */
#[TypeScript]
final class AgentPageTargetData extends Data
{
    /**
     * @param  list<ChildPageTabData>  $tabs
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly bool $isRetired,
        #[Ulid]
        public readonly string|null $liveSessionId,
        public readonly PageActionSetData $actions,
        #[DataCollectionOf(ChildPageTabData::class)]
        public readonly array $tabs,
    ) {}
}
