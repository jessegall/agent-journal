<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\KeywordSyntax;
use Domain\Scripts\Nodes\DispatchNode;
use Override;

/**
 * The word DISPATCH.
 */
final readonly class DispatchKeyword implements ScriptKeyword
{
    #[Override]
    public static function words(): string
    {
        return 'DISPATCH';
    }

    #[Override]
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::line()->withName('command')->withArguments('arguments');
    }

    #[Override]
    public function recipients(): array
    {
        return [];
    }

    #[Override]
    public function node(): string
    {
        return DispatchNode::class;
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.dispatch_keyword.help');
    }
}
