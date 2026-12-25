<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Engine\Options\None;
use App\Engine\Shell\Parsing\Dto\ShellLine;
use App\Engine\Shell\Parsing\Enums\LineOutcome;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use Domain\Core\Agents\Support\RunText;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(RunText::class)]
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
     * The line as it is read, before it is split.
     */
    private static function lineOf(string $source): ShellLine
    {
        return new ShellLine($source, ShellDialect::Bash, LineOutcome::Complete, [], new None());
    }
}
