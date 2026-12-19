<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use Domain\Scripts\Contracts\ScriptKeyword;
use Domain\Scripts\Language\KeywordSyntax;
use Domain\Scripts\Nodes\VarNode;
use Override;

/**
 * The word VAR.
 */
final readonly class VarKeyword implements ScriptKeyword
{
    #[Override]
    public static function words(): string
    {
        return 'VAR';
    }

    #[Override]
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::line()->withNewName()->withAssignedValue('value');
    }

    #[Override]
    public function recipients(): array
    {
        return [];
    }

    #[Override]
    public function node(): string
    {
        return VarNode::class;
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.var_keyword.help');
    }
}
