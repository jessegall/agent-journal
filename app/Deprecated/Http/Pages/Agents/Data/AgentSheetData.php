<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Agents\Data;

use App\Deprecated\Http\Pages\ListPage\Data\PageComponentData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The sheet an agent's page opens beside its General tab: its key, its name and the component that draws it.
 *
 * @deprecated
 */
#[TypeScript]
final class AgentSheetData extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly PageComponentData $component,
    ) {}
}
