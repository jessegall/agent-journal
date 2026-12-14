<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\KeywordSyntax;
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
        return SetNode::class;
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.set_keyword.help');
    }
}
