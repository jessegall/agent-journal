<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class InboxScrollScopesData extends Data
{
    /**
     * @param  list<InboxScrollScopeData>  $scopes
     * @param  list<TerminalScrollScopeData>  $terminals
     */
    public function __construct(
        public readonly int $registration,
        #[DataCollectionOf(InboxScrollScopeData::class)]
        public readonly array $scopes,
        #[DataCollectionOf(TerminalScrollScopeData::class)]
        public readonly array $terminals = [],
    ) {}
}
