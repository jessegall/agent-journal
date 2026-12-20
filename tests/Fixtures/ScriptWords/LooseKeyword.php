<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScriptWords;

use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptKeyword;
use Domain\Scripts\Language\KeywordSyntax;

/**
 * A word no domain names.
 */
#[Keyword('WHISPER', ShoutNode::class)]
final readonly class LooseKeyword implements ScriptKeyword
{
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::line()->withText('text');
    }

    public function help(): string
    {
        return 'Says it loudly.';
    }
}
