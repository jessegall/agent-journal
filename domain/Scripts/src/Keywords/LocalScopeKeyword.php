<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptKeyword;
use Domain\Scripts\Language\KeywordSyntax;
use Domain\Scripts\Nodes\LocalScopeNode;
use Override;

/**
 * The words LOCAL SCOPE.
 */
#[Keyword('LOCAL SCOPE', LocalScopeNode::class)]
final readonly class LocalScopeKeyword implements ScriptKeyword
{
    #[Override]
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::topLevelLine()->withName('scope');
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.local_scope_keyword.help');
    }
}
