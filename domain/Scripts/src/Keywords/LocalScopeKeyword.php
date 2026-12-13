<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\KeywordSyntax;
use Domain\Scripts\Nodes\LocalScopeNode;
use Override;

/**
 * The words LOCAL SCOPE.
 */
final readonly class LocalScopeKeyword implements ScriptKeyword
{
    #[Override]
    public static function words(): string
    {
        return 'LOCAL SCOPE';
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
        return LocalScopeNode::class;
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.local_scope_keyword.help');
    }
}
