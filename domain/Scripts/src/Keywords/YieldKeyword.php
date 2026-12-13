<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\KeywordSyntax;
use Domain\Scripts\Nodes\YieldNode;
use Override;

/**
 * The word YIELD.
 */
final readonly class YieldKeyword implements ScriptKeyword
{
    #[Override]
    public static function words(): string
    {
        return 'YIELD';
    }

    #[Override]
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::line()->withText('text');
    }

    #[Override]
    public function recipients(): array
    {
        return [];
    }

    #[Override]
    public function node(): string
    {
        return YieldNode::class;
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.yield_keyword.help');
    }
}
