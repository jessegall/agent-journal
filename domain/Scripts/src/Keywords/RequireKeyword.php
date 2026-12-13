<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\KeywordSyntax;
use Domain\Scripts\Nodes\RequireNode;
use Override;

/**
 * The word REQUIRE.
 */
final readonly class RequireKeyword implements ScriptKeyword
{
    #[Override]
    public static function words(): string
    {
        return 'REQUIRE';
    }

    #[Override]
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::line()->withCondition('condition');
    }

    #[Override]
    public function recipients(): array
    {
        return [];
    }

    #[Override]
    public function node(): string
    {
        return RequireNode::class;
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.require_keyword.help');
    }
}
