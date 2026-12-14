<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\KeywordSyntax;
use Override;

/**
 * NOTE "text": a word a test package brings, which gives its text back as a line.
 */
final readonly class NoteKeyword implements ScriptKeyword
{
    #[Override]
    public static function words(): string
    {
        return 'NOTE';
    }

    #[Override]
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::line()->withText('text');
    }

    #[Override]
    public function recipients(): array
    {
        return [];
    }

    #[Override]
    public function node(): string
    {
        return NoteNode::class;
    }

    #[Override]
    public function help(): string
    {
        return 'NOTE "text" gives its text back.';
    }
}
