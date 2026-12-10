<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents\Data;

use App\Http\Pages\ChildPages\Data\ChildPageTabData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The chosen agent's header on every tab of its page: its name, whether it is retired and its tabs.
 *
 * @deprecated
 */
#[TypeScript]
final class AgentHeaderData extends Data
{
    /**
     * @param  list<ChildPageTabData>  $tabs
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly bool $isRetired,
        #[DataCollectionOf(ChildPageTabData::class)]
        public readonly array $tabs,
    ) {}
}
