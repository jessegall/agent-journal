<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use Domain\Scripts\Contracts\ScriptKeyword;
use Domain\Scripts\Language\KeywordSyntax;
use Domain\Scripts\Nodes\StopNode;
use Domain\Scripts\Recipients\AgentRecipient;
use Override;

/**
 * The word STOP.
 */
final readonly class StopKeyword implements ScriptKeyword
{
    #[Override]
    public static function words(): string
    {
        return 'STOP';
    }

    #[Override]
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::line();
    }

    #[Override]
    public function recipients(): array
    {
        return [AgentRecipient::class];
    }

    #[Override]
    public function node(): string
    {
        return StopNode::class;
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.stop_keyword.help');
    }
}
