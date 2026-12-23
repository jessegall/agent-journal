<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Parsing\Dto\Argument;
use App\Engine\Shell\Parsing\Dto\CommandSegment;

/**
 * Recognises a lint of single files, such as php -l or a linter given only file names. It ends within a second, so it
 * needs no process, as one of a whole project does.
 */
final readonly class FileLintReader
{
    /**
     * The option with which a command only reads the syntax of a file, by the command.
     */
    private const array SYNTAX_OPTIONS = [
        'php' => ['-l', '--syntax-check'],
        'sh' => ['-n'],
        'bash' => ['-n'],
        'dash' => ['-n'],
        'zsh' => ['-n'],
        'node' => ['-c', '--check'],
        'ruby' => ['-c'],
        'perl' => ['-c'],
    ];

    /**
     * The commands that lint the files they are given.
     */
    private const array LINTERS = [
        'pint',
        'php-cs-fixer',
        'phpcs',
        'prettier',
        'eslint',
        'oxlint',
        'biome',
        'stylelint',
        'shellcheck',
        'hadolint',
    ];

    /**
     * The words with which a linter gets its task, next to the files.
     */
    private const array SUBCOMMANDS = ['check', 'lint', 'format', 'fix'];

    /**
     * The options of a linter whose value is the argument after them.
     */
    private const array OPTIONS_WITH_VALUE = [
        '--config',
        '--config-path',
        '--ignore-path',
        '--rules',
        '--standard',
        '--format',
        '-c',
        '-f',
    ];

    /**
     * The commands that run the linter in their arguments elsewhere or fetch it first.
     */
    private const array CARRIERS = ['docker', 'podman', 'npx', 'bunx', 'env', 'command', 'time', 'timeout', 'xargs'];

    /**
     * What stands for a word known only when the line runs, which is no name of a file.
     */
    private const string UNKNOWN_WORD = '$';

    /**
     * A name with an extension and no wildcard, as a file has.
     */
    private const string FILE = '/^[^*?]*[^*?\/.]\.\w+$/';

    /**
     * Whether the command only lints single files.
     */
    public static function isFileLint(CommandSegment $segment): bool
    {
        $words = self::wordsOf($segment);

        return self::linterIndexIn($words)
            ->filter(static fn (int $index): bool => self::isLintOfFiles(array_slice($words, $index)))
            ->isDefined();
    }

    /**
     * The command and its arguments.
     *
     * @param  CommandSegment  $segment
     * @return list<string>
     */
    private static function wordsOf(CommandSegment $segment): array
    {
        $arguments = array_map(static fn (Argument $argument): Option => $argument->literal(), $segment->arguments);

        return array_map(
            static fn (Option $word): string => $word->getOrElse(self::UNKNOWN_WORD),
            [$segment->programName(), ...$arguments],
        );
    }

    /**
     * The index of the linter: the command itself, or the one it runs elsewhere.
     *
     * @param  list<string>  $words
     * @return Option<int>
     */
    private static function linterIndexIn(array $words): Option
    {
        if (self::isLinter($words[0])) {
            return Option::fromValue(0);
        }

        if (! in_array(basename($words[0]), self::CARRIERS, true)) {
            return new None();
        }

        return Option::fromValue(array_find_key($words, self::isLinter(...)));
    }

    /**
     * Whether the word, written with its folder or without it, is a command that can lint single files.
     */
    private static function isLinter(string $word): bool
    {
        $command = basename($word);

        return array_key_exists($command, self::SYNTAX_OPTIONS) || in_array($command, self::LINTERS, true);
    }

    /**
     * Whether the linter reads only the syntax of a file, or lints files that are all named.
     *
     * @param  list<string>  $words  the linter and its arguments
     * @return bool
     */
    private static function isLintOfFiles(array $words): bool
    {
        $command = basename($words[0]);
        $arguments = array_slice($words, 1);

        if (array_key_exists($command, self::SYNTAX_OPTIONS)) {
            return array_intersect(array_slice($arguments, 0, 1), self::SYNTAX_OPTIONS[$command]) !== [];
        }

        $operands = array_filter(self::withoutOptionValues($arguments), self::isOperand(...));

        return $operands !== [] && array_all($operands, self::isFile(...));
    }

    /**
     * The arguments without those that belong to an option, such as the settings file after --config.
     *
     * @param  list<string>  $arguments
     * @return array<int, string>
     */
    private static function withoutOptionValues(array $arguments): array
    {
        return array_filter(
            $arguments,
            static fn (int $index): bool => Option::fromArraysValue($arguments, $index - 1)
                ->filter(in_array(?, self::OPTIONS_WITH_VALUE, true))
                ->isEmpty(),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * Whether the argument is something to lint: no option and no subcommand.
     */
    private static function isOperand(string $argument): bool
    {
        return ! str_starts_with($argument, '-') && ! in_array($argument, self::SUBCOMMANDS, true);
    }

    /**
     * Whether the word names one file.
     */
    private static function isFile(string $word): bool
    {
        return preg_match(self::FILE, $word) === 1;
    }
}
