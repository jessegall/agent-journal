<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptKeyword;
use Domain\Scripts\Language\KeywordSyntax;
use Domain\Scripts\Nodes\UseNode;
use Override;

/**
 * The word USE.
 */
#[Keyword('USE', UseNode::class)]
final readonly class UseKeyword implements ScriptKeyword
{
    #[Override]
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::topLevelLine()->withName('group');
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.use_keyword.help');
    }
}
