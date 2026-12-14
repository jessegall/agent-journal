<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\KeywordSyntax;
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
        return KeywordSyntax::line()->withNewName('name')->withAssignedValue('value');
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
