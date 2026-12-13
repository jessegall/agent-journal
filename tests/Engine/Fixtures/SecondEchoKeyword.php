<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\KeywordSyntax;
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
