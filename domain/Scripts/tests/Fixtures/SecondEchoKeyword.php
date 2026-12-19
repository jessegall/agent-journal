<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Fixtures;

use Domain\Scripts\Contracts\ScriptKeyword;
use Domain\Scripts\Language\KeywordSyntax;
use Override;

/**
 * A second test word with the same word as EchoKeyword.
 */
final readonly class SecondEchoKeyword implements ScriptKeyword
{
    #[Override]
    public static function words(): string
    {
        return 'ECHO';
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
        return EchoNode::class;
    }

    #[Override]
    public function help(): string
    {
        return 'test';
    }
}
