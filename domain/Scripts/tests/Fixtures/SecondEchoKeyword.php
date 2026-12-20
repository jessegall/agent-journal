<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Fixtures;

use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptKeyword;
use Domain\Scripts\Language\KeywordSyntax;
use Override;

/**
 * A second test word with the same word as EchoKeyword.
 */
#[Keyword('ECHO', EchoNode::class)]
final readonly class SecondEchoKeyword implements ScriptKeyword
{
    #[Override]
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::line()->withText('text');
    }

    #[Override]
    public function help(): string
    {
        return 'test';
    }
}
