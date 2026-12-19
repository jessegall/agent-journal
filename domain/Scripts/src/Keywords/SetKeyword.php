<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use Domain\Scripts\Contracts\ScriptKeyword;
use Domain\Scripts\Language\KeywordSyntax;
use Domain\Scripts\Nodes\SetNode;
use Override;

/**
 * The word SET.
 */
final readonly class SetKeyword implements ScriptKeyword
{
    #[Override]
    public static function words(): string
    {
        return 'SET';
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
        return SetNode::class;
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.set_keyword.help');
    }
}
