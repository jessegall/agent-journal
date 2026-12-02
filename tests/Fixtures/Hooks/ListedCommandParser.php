<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks;

use App\Agents\Data\CommandPart;
use App\CommandRules\Enums\CommandEffect;
use App\CommandRules\Enums\CommandType;
use App\CommandRules\Enums\ParseOutcome;
use App\Processes\Contracts\ShellCommandParser;
use App\Processes\Enums\PartJoin;
use App\Processes\Enums\ShellDialect;
use App\Processes\Data\ShellCommand;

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
            CommandEffect::ReadsOnly,
            CommandType::Ordinary,
            false,
            PartJoin::And,
        );
        $artisanTest = new CommandPart(
            'php',
            ['artisan', 'test'],
            CommandEffect::ReadsOnly,
            CommandType::Verification,
            true,
        );

        return match ($line) {
            'composer test' => self::known($line, $dialect, new CommandPart(
                'composer',
                ['test'],
                CommandEffect::ChangesFiles,
                CommandType::Verification,
                false,
            )),
            'git status' => self::known(
                $line,
                $dialect,
                new CommandPart('git', ['status'], CommandEffect::ReadsOnly, CommandType::Ordinary, false),
            ),
            'php artisan test' => self::known($line, $dialect, $artisanTest),
            'npm run build' => self::known(
                $line,
                $dialect,
                new CommandPart('npm', ['run', 'build'], CommandEffect::ChangesFiles, CommandType::Build, true),
            ),
            'phpstan analyse' => self::known(
                $line,
                $dialect,
                new CommandPart('phpstan', ['analyse'], CommandEffect::ReadsOnly, CommandType::Verification, false),
            ),
            'git status && php artisan test' => self::known($line, $dialect, $gitStatus, $artisanTest),
            'mystery-tool && php artisan test' => self::known(
                $line,
                $dialect,
                new CommandPart(
                    'mystery-tool',
                    [],
                    CommandEffect::ChangesFiles,
                    CommandType::Unknown,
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
