<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScriptWords;

use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptKeyword;
use Domain\Scripts\Language\KeywordSyntax;

/**
 * A word two domains name.
 */
#[Keyword('MURMUR', ShoutNode::class)]
final readonly class SharedKeyword implements ScriptKeyword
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
