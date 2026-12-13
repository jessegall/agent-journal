<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\KeywordSyntax;
use Domain\Scripts\Language\Grammar\Nodes\HandlerNode;
use Override;

/**
 * The word ON.
 */
final readonly class OnKeyword implements ScriptKeyword
{
    #[Override]
    public static function words(): string
    {
        return 'ON';
    }

    #[Override]
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::topLevelBlock()->withName('trigger');
    }

    #[Override]
    public function recipients(): array
    {
        return [];
    }

    #[Override]
    public function node(): string
    {
        return HandlerNode::class;
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.on_keyword.help');
    }
}
