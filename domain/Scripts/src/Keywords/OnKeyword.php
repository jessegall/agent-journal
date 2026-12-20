<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptKeyword;
use Domain\Scripts\Language\Grammar\Nodes\HandlerNode;
use Domain\Scripts\Language\KeywordSyntax;
use Override;

/**
 * The word ON.
 */
#[Keyword('ON', HandlerNode::class)]
final readonly class OnKeyword implements ScriptKeyword
{
    #[Override]
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::topLevelBlock()->withName('trigger');
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.on_keyword.help');
    }
}
