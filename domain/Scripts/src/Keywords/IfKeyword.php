<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\KeywordSyntax;
use Domain\Scripts\Nodes\IfNode;
use Override;

/**
 * The word IF.
 */
final readonly class IfKeyword implements ScriptKeyword
{
    #[Override]
    public static function words(): string
    {
        return 'IF';
    }

    #[Override]
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::block()->withCondition('condition')->withElse('otherwise');
    }

    #[Override]
    public function recipients(): array
    {
        return [];
    }

    #[Override]
    public function node(): string
    {
        return IfNode::class;
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.if_keyword.help');
    }
}
