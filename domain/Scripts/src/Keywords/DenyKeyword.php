<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\KeywordSyntax;
use Domain\Scripts\Nodes\DenyNode;
use Override;

/**
 * The word DENY.
 */
final readonly class DenyKeyword implements ScriptKeyword
{
    #[Override]
    public static function words(): string
    {
        return 'DENY';
    }

    #[Override]
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::line()->withValue('value');
    }

    #[Override]
    public function recipients(): array
    {
        return [];
    }

    #[Override]
    public function node(): string
    {
        return DenyNode::class;
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.deny_keyword.help');
    }
}
