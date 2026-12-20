<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Fixtures;

use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptKeyword;
use Domain\Scripts\Language\KeywordSyntax;
use Override;

/**
 * NOTE "text": a word a test package brings, which gives its text back as a line.
 */
#[Keyword('NOTE', NoteNode::class)]
final readonly class NoteKeyword implements ScriptKeyword
{
    #[Override]
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::line()->withText('text');
    }

    #[Override]
    public function help(): string
    {
        return 'NOTE "text" gives its text back.';
    }
}
