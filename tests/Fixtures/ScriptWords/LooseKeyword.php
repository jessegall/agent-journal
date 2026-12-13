<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScriptWords;

use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\KeywordSyntax;

/**
 * A word no domain names.
 */
final readonly class LooseKeyword implements ScriptKeyword
{
    public static function words(): string
    {
        return 'WHISPER';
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
