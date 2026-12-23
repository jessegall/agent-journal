<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Parsing\Dto\Argument;
use App\Engine\Shell\Parsing\Dto\CommandSegment;

/**
 * Tells a quick check of single files, such as php -l or a style check of named files, from one of a whole project. It is
 * done in a moment, so it needs no process.
 */
final readonly class FileCheckReader
{
    /**
     * The option with which a program only reads the syntax of a file, by the program.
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
     * The programs that check the style of the files they are given.
     */
    private const array STYLE_CHECKS = [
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
     * The words with which a style check says what to do, next to the files.
     */
    private const array SUBCOMMANDS = ['check', 'lint', 'format', 'fix'];

    /**
     * The options of a style check whose value is the argument after them.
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
     * The programs that run the check in their arguments elsewhere or fetch it first.
     */
    private const array CARRIERS = ['docker', 'podman', 'npx', 'bunx', 'env', 'command', 'time', 'timeout', 'xargs'];

    /**
     * A name with an extension and no wildcard, as a file has.
     */
    private const string FILE = '/^[^*?]*[^*?\/.]\.\w+$/';

    /**
     * Whether the command only checks single files.
     */
    public static function isFileCheck(CommandSegment $segment): bool
    {
        $words = self::wordsOf($segment);
        $start = self::checkIn($words);

        return $start->filter(static fn (int $index): bool => self::checksFiles(
            basename($words[$index]),
            array_slice($words, $index + 1),
        ))->isDefined();
    }

    /**
     * The command and its arguments; a word that is known only when the line runs is empty.
     *
     * @param  CommandSegment  $segment
     * @return list<string>
     */
    private static function wordsOf(CommandSegment $segment): array
    {
        $arguments = array_map(
            static fn (Argument $argument): string => $argument->literal()->getOrElse(''),
            $segment->arguments,
        );

        return [$segment->programName()->getOrElse(''), ...$arguments];
    }

    /**
     * The index of the program that checks: the command itself, or the one it runs elsewhere.
     *
     * @param  list<string>  $words
     * @return Option<int>
     */
    private static function checkIn(array $words): Option
    {
        $isCheck = static fn (string $word): bool => self::isCheckProgram(basename($word));

        if ($isCheck($words[0])) {
            return Option::fromValue(0);
        }

        if (! in_array(basename($words[0]), self::CARRIERS, true)) {
            return new None();
        }

        return Option::fromValue(array_find_key($words, $isCheck));
    }

    /**
     * Whether the program is one that can check single files.
     */
    private static function isCheckProgram(string $program): bool
    {
        return array_key_exists($program, self::SYNTAX_OPTIONS) || in_array($program, self::STYLE_CHECKS, true);
    }

    /**
     * Whether the program reads only the syntax of a file, or checks the style of files that are all named.
     *
     * @param  string  $program
     * @param  list<string>  $arguments
     * @return bool
     */
    private static function checksFiles(string $program, array $arguments): bool
    {
        if (array_key_exists($program, self::SYNTAX_OPTIONS)) {
            return array_intersect(array_slice($arguments, 0, 1), self::SYNTAX_OPTIONS[$program]) !== [];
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
            static fn (int $index): bool => ! in_array($arguments[$index - 1] ?? '', self::OPTIONS_WITH_VALUE, true),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * Whether the argument is something to check: no option and no word that says what to do.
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
