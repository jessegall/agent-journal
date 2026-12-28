<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Lines\Dto\Argument;
use App\Engine\Shell\Lines\Dto\CommandSegment;
use App\Engine\Shell\Lines\Dto\Redirect;

/**
 * Reads the words of one command that can name a path. The text a search looks for names none, and neither does a slash
 * alone given to a command that takes no folder, such as the separator of cut.
 */
final readonly class PathWordReader
{
    /**
     * The commands whose first word is the text they look for.
     */
    private const array SEARCHES = ['grep', 'egrep', 'fgrep', 'rg', 'ag', 'ack'];

    /**
     * The options of a search that names its text elsewhere or looks for none.
     */
    private const array OPTIONS_WITHOUT_TEXT = ['-f', '--file', '--files'];

    /**
     * The commands, next to the searches, that take a whole folder.
     */
    private const array FOLDER_COMMANDS = [
        'cd',
        'pushd',
        'ls',
        'tree',
        'find',
        'fd',
        'du',
        'rm',
        'cp',
        'mv',
        'ln',
        'rsync',
        'tar',
        'chmod',
        'chown',
    ];

    /**
     * The commands that run the command after them.
     */
    private const array CARRIERS = ['sudo', 'env', 'command', 'time', 'timeout', 'nice', 'nohup', 'xargs', 'git'];

    /**
     * The folder that holds every other folder.
     */
    private const string ROOT = '/';

    /**
     * The words that can name a path, the targets of the redirects included.
     *
     * @param  CommandSegment  $segment
     * @return list<string>
     */
    public static function read(CommandSegment $segment): array
    {
        $words = array_map(static fn (Argument $argument): Option => $argument->literal(), $segment->arguments);
        $carried = self::carriedCommandIn($segment, $words);
        $command = $carried->flatMap(static fn (int $index): Option => $words[$index])->orElse($segment->programName());

        $arguments = self::argumentsOf($words, $command, $carried);

        return [...$arguments, ...self::targetsOf($segment->redirects)];
    }

    /**
     * The files the redirects name; one that is only known when the line runs is left out.
     *
     * @param  list<Redirect>  $redirects
     * @return list<string>
     */
    public static function targetsOf(array $redirects): array
    {
        return self::literalsOf(array_map(
            static fn (Redirect $redirect): Option => $redirect->target->literal(),
            $redirects,
        ));
    }

    /**
     * The index of the command another one runs, such as the grep after xargs; none for a command that runs no other.
     *
     * @param  CommandSegment  $segment
     * @param  list<Option<string>>  $words
     * @return Option<int>
     */
    private static function carriedCommandIn(CommandSegment $segment, array $words): Option
    {
        if (! self::isAmong(self::CARRIERS, $segment->programName())) {
            return new None();
        }

        $known = [...self::SEARCHES, ...self::FOLDER_COMMANDS];

        return Option::fromValue(array_find_key($words, self::isAmong($known, ?)));
    }

    /**
     * Whether the command, written with its folder or without it, is one of the names.
     *
     * @param  list<string>  $names
     * @param  Option<string>  $command
     * @return bool
     */
    private static function isAmong(array $names, Option $command = new None()): bool
    {
        return $command->map(basename(...))->filter(in_array(?, $names, true))->isDefined();
    }

    /**
     * The arguments of the command that can name a path.
     *
     * @param  list<Option<string>>  $words
     * @param  Option<string>  $command
     * @param  Option<int>  $carried  the index of the command among the words, when another one runs it
     * @return list<string>
     */
    private static function argumentsOf(
        array $words,
        Option $command = new None(),
        Option $carried = new None(),
    ): array {
        if (self::isAmong(self::SEARCHES, $command)) {
            return self::literalsOf(self::withoutSearchedText($words, $carried));
        }

        $literals = self::literalsOf($words);

        if (self::isAmong(self::FOLDER_COMMANDS, $command)) {
            return $literals;
        }

        return array_values(array_filter($literals, self::isMoreThanRoot(...)));
    }

    /**
     * The words without the text the search looks for: the first after it that is no option and no number of one. A text
     * known only when the line runs counts as one.
     *
     * @param  list<Option<string>>  $words
     * @param  Option<int>  $search  the index of the search among the words
     * @return list<Option<string>>
     */
    private static function withoutSearchedText(array $words, Option $search = new None()): array
    {
        if (array_intersect(self::literalsOf($words), self::OPTIONS_WITHOUT_TEXT) !== []) {
            return $words;
        }

        $start = $search->map(static fn (int $index): int => $index + 1)->getOrElse(0);

        foreach (array_slice($words, $start, preserve_keys: true) as $index => $word) {
            if ($word->filter(self::isOptionOrNumber(...))->isEmpty()) {
                unset($words[$index]);

                break;
            }
        }

        return array_values($words);
    }

    /**
     * Whether the word is an option or a number.
     */
    private static function isOptionOrNumber(string $word): bool
    {
        return str_starts_with($word, '-') || ctype_digit($word);
    }

    /**
     * Whether the word is more than the root folder alone, also as the value of an option.
     */
    private static function isMoreThanRoot(string $word): bool
    {
        return $word !== self::ROOT && ! str_ends_with($word, '='.self::ROOT);
    }

    /**
     * The words that are written out.
     *
     * @param  list<Option<string>>  $words
     * @return list<string>
     */
    private static function literalsOf(array $words): array
    {
        $literals = [];

        foreach ($words as $word) {
            array_push($literals, ...$word);
        }

        return $literals;
    }
}
