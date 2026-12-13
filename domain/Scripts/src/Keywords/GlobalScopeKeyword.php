<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\KeywordSyntax;
use Domain\Scripts\Nodes\GlobalScopeNode;
use Override;

/**
 * The words GLOBAL SCOPE.
 */
final readonly class GlobalScopeKeyword implements ScriptKeyword
{
    #[Override]
    public static function words(): string
    {
        return 'GLOBAL SCOPE';
    }

    #[Override]
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::topLevelLine()->withName('scope');
    }

    #[Override]
    public function recipients(): array
    {
        return [];
    }

    #[Override]
    public function node(): string
    {
        return GlobalScopeNode::class;
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.global_scope_keyword.help');
    }
}
