<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScriptWords;

use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\KeywordSyntax;

/**
 * A word two domains name.
 */
final readonly class SharedKeyword implements ScriptKeyword
{
    public static function words(): string
    {
        return 'MURMUR';
    }

    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::line()->withText('text');
    }

    public function recipients(): array
    {
        return [];
    }

    public function node(): string
    {
        return ShoutNode::class;
    }

    public function help(): string
    {
        return 'Says it loudly.';
    }
}
