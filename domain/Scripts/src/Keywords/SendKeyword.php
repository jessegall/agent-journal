<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\KeywordSyntax;
use Domain\Scripts\Nodes\SendNode;
use Override;

/**
 * The word SEND.
 */
final readonly class SendKeyword implements ScriptKeyword
{
    #[Override]
    public static function words(): string
    {
        return 'SEND';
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
        return SendNode::class;
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.send_keyword.help');
    }
}
