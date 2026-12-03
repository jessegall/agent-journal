<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks;

use App\Agents\Data\CommandPart;
use App\Processes\Contracts\ShellCommandParser;
use App\Processes\Data\ShellCommand;
use App\Processes\Enums\PartJoin;
use App\Processes\Enums\ShellDialect;
use App\Shell\Enums\ParseOutcome;
use App\Shell\Enums\ShellEffect;
use App\Shell\Enums\ShellType;

/**
 * A parser for tests that knows a few lines by heart and reads every other line as unparsed.
 */
final class ListedCommandParser implements ShellCommandParser
{
    public function parse(string $line, ShellDialect $dialect): ShellCommand
    {
        $gitStatus = new CommandPart(
            'git',
            ['status'],
            ShellEffect::ReadsOnly,
            ShellType::Ordinary,
            false,
            PartJoin::And,
        );
        $artisanTest = new CommandPart(
            'php',
            ['artisan', 'test'],
            ShellEffect::ReadsOnly,
            ShellType::Verification,
            true,
        );

        return match ($line) {
            'composer test' => self::known($line, $dialect, new CommandPart(
                'composer',
                ['test'],
                ShellEffect::ChangesFiles,
                ShellType::Verification,
                false,
            )),
            'git status' => self::known(
                $line,
                $dialect,
                new CommandPart('git', ['status'], ShellEffect::ReadsOnly, ShellType::Ordinary, false),
            ),
            'php artisan test' => self::known($line, $dialect, $artisanTest),
            'npm run build' => self::known(
                $line,
                $dialect,
                new CommandPart('npm', ['run', 'build'], ShellEffect::ChangesFiles, ShellType::Build, true),
            ),
            'phpstan analyse' => self::known(
                $line,
                $dialect,
                new CommandPart('phpstan', ['analyse'], ShellEffect::ReadsOnly, ShellType::Verification, false),
            ),
            'git status && php artisan test' => self::known($line, $dialect, $gitStatus, $artisanTest),
            'mystery-tool && php artisan test' => self::known(
                $line,
                $dialect,
                new CommandPart(
                    'mystery-tool',
                    [],
                    ShellEffect::ChangesFiles,
                    ShellType::Unknown,
                    false,
                    PartJoin::And,
                ),
                $artisanTest,
            ),
            default => new ShellCommand($line, $dialect, ParseOutcome::Unparsed, []),
        };
    }

    private static function known(string $line, ShellDialect $dialect, CommandPart ...$parts): ShellCommand
    {
        return new ShellCommand($line, $dialect, ParseOutcome::Complete, array_values($parts));
    }
}
