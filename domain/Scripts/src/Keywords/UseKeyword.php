<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\KeywordSyntax;
use Domain\Scripts\Nodes\UseNode;
use Override;

/**
 * The word USE.
 */
final readonly class UseKeyword implements ScriptKeyword
{
    #[Override]
    public static function words(): string
    {
        return 'USE';
    }

    #[Override]
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::topLevelLine()->withName('group');
    }

    #[Override]
    public function recipients(): array
    {
        return [];
    }

    #[Override]
    public function node(): string
    {
        return UseNode::class;
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.use_keyword.help');
    }
}
