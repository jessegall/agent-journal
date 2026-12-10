<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class ChatScrollScopesData extends Data
{
    /**
     * @param  list<ChatScrollScopeData>  $scopes
     * @param  list<TerminalScrollScopeData>  $terminals
     */
    public function __construct(
        public readonly int $registration,
        #[DataCollectionOf(ChatScrollScopeData::class)]
        public readonly array $scopes,
        #[DataCollectionOf(TerminalScrollScopeData::class)]
        public readonly array $terminals = [],
    ) {}
}
