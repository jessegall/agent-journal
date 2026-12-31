<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Engine\Shell\Lines\Dto\ShellLine;
use App\Engine\Shell\Lines\Enums\LineOutcome;
use Domain\Core\Agents\Support\RunText;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RunText::class)]
final class RunTextTest extends EngineTestCase
{
    #[TestWith(['echo "%s"; while true; do sleep 5; done', 'echo _; while true; do sleep 5; done'])]
    #[TestWith(["echo '%s'; pkill node", 'echo _; pkill node'])]
    #[TestWith(["cat <<'END'\n%s\nEND\npkill node", "cat _\npkill node"])]
    #[TestWith(["ls # %s\npkill node", "ls _\npkill node"])]
    #[TestWith(['echo "%s; pkill node', 'echo "%s; pkill node'])]
    public function test_what_runs_after_a_long_text_is_still_seen(string $line, string $expected): void
    {
        $text = str_repeat('a long \" text ', 4_500);

        $this->assertSame(sprintf($expected, $text), RunText::of(self::lineOf(sprintf($line, $text))));
    }

    /**
     * A line with this text, without its segments.
     */
    private static function lineOf(string $source): ShellLine
    {
        return new ShellLine(
            source: $source,
            outcome: LineOutcome::Complete,
            segments: [],
            compoundRedirects: [],
            actions: [],
            isKnown: false,
            isReadOnly: false,
            changesFiles: false,
            changesFilesInContainer: false,
            isSingleCommand: false,
            hasTokens: false,
            unfilledTokens: [],
        );
    }
}
