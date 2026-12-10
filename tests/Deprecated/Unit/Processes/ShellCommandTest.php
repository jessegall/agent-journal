<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Processes;

use App\Agents\Dtos\CommandSegment;
use App\Deprecated\Processes\Dtos\ShellCommand;
use App\Deprecated\Processes\Enums\SegmentJoin;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Shell\Enums\ParseOutcome;
use App\Deprecated\Shell\Enums\ShellEffect;
use App\Deprecated\Shell\Enums\ShellType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A shell line says what running it does: it only reads, or it changes files or could. One is never both.
 */
final class ShellCommandTest extends TestCase
{
    /**
     * @return iterable<string, array{ShellCommand, bool}>
     */
    public static function lines(): iterable
    {
        yield 'a line read whole whose segments only read' => [
            self::line(ParseOutcome::Complete, ShellEffect::ReadsOnly, ShellEffect::ReadsOnly),
            true,
        ];
        yield 'a line with one segment that changes files' => [
            self::line(ParseOutcome::Complete, ShellEffect::ReadsOnly, ShellEffect::ChangesFiles),
            false,
        ];
        yield 'a line with a segment whose effect is unknown' => [
            self::line(ParseOutcome::Complete, ShellEffect::Unknown),
            false,
        ];
        yield 'a line the parser could not read' => [self::line(ParseOutcome::Unparsed), false];
    }

    #[DataProvider('lines')]
    public function test_a_line_reads_only_exactly_when_it_does_not_change_files(ShellCommand $line, bool $readsOnly): void
    {
        $this->assertSame($readsOnly, $line->readsOnly());
        $this->assertSame(! $readsOnly, $line->changesFiles());
    }

    private static function line(ParseOutcome $outcome, ShellEffect ...$effects): ShellCommand
    {
        $segments = array_map(
            fn (ShellEffect $effect) => new CommandSegment('driver', [], $effect, ShellType::Ordinary, false, SegmentJoin::End),
            array_values($effects),
        );

        return new ShellCommand('the line', ShellDialect::Bash, $outcome, $segments);
    }
}
