<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptKeyword;
use Domain\Scripts\Language\KeywordSyntax;
use Domain\Scripts\Nodes\IfNode;
use Override;

/**
 * The word IF.
 */
#[Keyword('IF', IfNode::class)]
final readonly class IfKeyword implements ScriptKeyword
{
    #[Override]
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::block()->withCondition('condition')->withElse('otherwise');
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.if_keyword.help');
    }
}
