<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Language;

use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Language\ScriptFormatter;
use Domain\Scripts\Language\ScriptRegistry;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ScriptFormatter::class)]
final class ScriptFormatterTest extends EngineTestCase
{
    private const string OUT_OF_ORDER = "ON StopRequested AS hook\n  SEND \"stop\"\nEND\nGLOBAL STORE stops = 0\n\n\nUSE Journal.Agents.Hooks\n# the agents\nGLOBAL SCOPE Journal.Actors.Scope.Agent\nLOCAL SCOPE Journal.Actors.Scope.Agent\n\nON ToolRequested AS hook\n  IF hook.tool IS \"Bash\"\n    SET stops = stops + 1\n  END\nEND\nUSE Journal.Actors.Scope\n";

    private const string IN_ORDER = "USE Journal.Agents.Hooks\nUSE Journal.Actors.Scope\n\n# the agents\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nGLOBAL STORE stops = 0\n\nON StopRequested AS hook\n  SEND \"stop\"\nEND\n\nLOCAL SCOPE Journal.Actors.Scope.Agent\nON ToolRequested AS hook\n  IF hook.tool IS \"Bash\"\n    SET stops = stops + 1\n  END\nEND\n";

    public function test_every_section_is_put_in_its_order_with_one_blank_line_between_them(): void
    {
        $this->assertSame(self::IN_ORDER, ScriptFormatter::format(self::OUT_OF_ORDER));
    }

    public function test_formatting_twice_gives_the_same_and_keeps_every_word(): void
    {
        $once = ScriptFormatter::format(self::OUT_OF_ORDER);

        $this->assertSame($once, ScriptFormatter::format($once));
        $this->assertSame(self::wordsOf(self::OUT_OF_ORDER), self::wordsOf($once));
    }

    public function test_a_block_without_its_end_keeps_every_line(): void
    {
        $broken = "USE Journal.Agents.Hooks\nON StopRequested AS hook\n  SEND \"stop\"\n";

        $this->assertSame(self::wordsOf($broken), self::wordsOf(ScriptFormatter::format($broken)));
    }

    public function test_every_word_that_opens_a_block_keeps_its_lines_together(): void
    {
        foreach ($this->app->make(ScriptRegistry::class)->keywords() as $keyword) {
            $syntax = $keyword->syntax();

            if (! $syntax->isBlock || $syntax->isTopLevel) {
                continue;
            }

            $words = Keyword::of($keyword)->words;
            $block = "ON StopRequested AS hook\n  {$words} hook\n    SEND \"a\"\n  END\n  SEND \"b\"\nEND\n";
            $use = "USE Journal.Agents.Hooks\n";

            $this->assertSame("{$use}\n{$block}", ScriptFormatter::format($block.$use), "{$words} opens no block here.");
        }
    }

    /**
     * The words of the text, sorted, so a lost or doubled line shows.
     *
     * @param  string  $text
     * @return list<string>
     */
    private static function wordsOf(string $text): array
    {
        $words = preg_split('/\s+/', trim($text)) ?: [];

        sort($words);

        return $words;
    }
}
