<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptKeyword;
use Domain\Scripts\Language\KeywordSyntax;
use Domain\Scripts\Nodes\ForEachNode;
use Override;

/**
 * The words FOR EACH.
 */
#[Keyword('FOR EACH', ForEachNode::class)]
final readonly class ForEachKeyword implements ScriptKeyword
{
    #[Override]
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::block()->withNewName()->withList('list');
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.for_each_keyword.help');
    }
}
