<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks;

use App\Agents\Dtos\CommandSegment;
use App\Deprecated\Processes\Contracts\ShellCommandParser;
use App\Deprecated\Processes\Dtos\ShellCommand;
use App\Deprecated\Processes\Enums\SegmentJoin;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Shell\Enums\ParseOutcome;
use App\Deprecated\Shell\Enums\ShellEffect;
use App\Deprecated\Shell\Enums\ShellType;

/**
 * A parser for tests that knows a few lines by heart and reads every other line as unparsed.
 */
final class ListedCommandParser implements ShellCommandParser
{
    public function parse(string $line, ShellDialect $dialect): ShellCommand
    {
        $gitStatus = new CommandSegment(
            'git',
            ['status'],
            ShellEffect::ReadsOnly,
            ShellType::Ordinary,
            false,
            SegmentJoin::And,
        );
        $artisanTest = new CommandSegment(
            'php',
            ['artisan', 'test'],
            ShellEffect::ReadsOnly,
            ShellType::Verification,
            true,
        );

        return match ($line) {
            'composer test' => self::known($line, $dialect, new CommandSegment(
                'composer',
                ['test'],
                ShellEffect::ChangesFiles,
                ShellType::Verification,
                false,
            )),
            'git status' => self::known(
                $line,
                $dialect,
                new CommandSegment('git', ['status'], ShellEffect::ReadsOnly, ShellType::Ordinary, false),
            ),
            'php artisan test' => self::known($line, $dialect, $artisanTest),
            'npm run build' => self::known(
                $line,
                $dialect,
                new CommandSegment('npm', ['run', 'build'], ShellEffect::ChangesFiles, ShellType::Build, true),
            ),
            'phpstan analyse' => self::known(
                $line,
                $dialect,
                new CommandSegment('phpstan', ['analyse'], ShellEffect::ReadsOnly, ShellType::Verification, false),
            ),
            'git status && php artisan test' => self::known($line, $dialect, $gitStatus, $artisanTest),
            'mystery-tool && php artisan test' => self::known(
                $line,
                $dialect,
                new CommandSegment(
                    'mystery-tool',
                    [],
                    ShellEffect::ChangesFiles,
                    ShellType::Unknown,
                    false,
                    SegmentJoin::And,
                ),
                $artisanTest,
            ),
            default => new ShellCommand($line, $dialect, ParseOutcome::Unparsed, []),
        };
    }

    private static function known(string $line, ShellDialect $dialect, CommandSegment ...$segments): ShellCommand
    {
        return new ShellCommand($line, $dialect, ParseOutcome::Complete, array_values($segments));
    }
}
