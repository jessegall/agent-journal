<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptKeyword;
use Domain\Scripts\Language\KeywordSyntax;
use Domain\Scripts\Nodes\VarNode;
use Override;

/**
 * The word VAR.
 */
#[Keyword('VAR', VarNode::class)]
final readonly class VarKeyword implements ScriptKeyword
{
    #[Override]
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::line()->withNewName()->withAssignedValue('value');
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.var_keyword.help');
    }
}
