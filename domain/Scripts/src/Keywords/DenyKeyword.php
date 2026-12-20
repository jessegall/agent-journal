<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptKeyword;
use Domain\Scripts\Language\KeywordSyntax;
use Domain\Scripts\Nodes\DenyNode;
use Override;

/**
 * The word DENY.
 */
#[Keyword('DENY', DenyNode::class)]
final readonly class DenyKeyword implements ScriptKeyword
{
    #[Override]
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::line()->withValue();
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.deny_keyword.help');
    }
}
