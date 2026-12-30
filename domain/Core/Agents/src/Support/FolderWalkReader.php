<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Shell\Lines\Dto\Argument;
use App\Engine\Shell\Lines\Dto\CommandSegment;

/**
 * Reads whether a command goes through the contents of a whole folder, the same as the program in Rust does.
 */
final class FolderWalkReader
{
    /**
     * The searches that go through a folder when told to.
     */
    private const array GREPS = ['grep', 'egrep', 'fgrep'];

    /**
     * The searches that go through a folder by themselves and leave hidden files out unless told otherwise.
     */
    private const array DEEP_SEARCHES = ['rg', 'ag', 'ack'];

    /**
     * The options that make a deep search read hidden files too.
     */
    private const array HIDDEN_OPTIONS = ['--hidden', '--unrestricted', '--glob', '--iglob', '--no-ignore-dot', '-.'];

    /**
     * The options that make a grep go through a folder.
     */
    private const array RECURSIVE_OPTIONS = [
        '--recursive',
        '--dereference-recursive',
        '--directories=recurse',
        '-drecurse',
    ];

    /**
     * The actions of find that hand the files it finds to a command.
     */
    private const array FIND_ACTIONS = ['-exec', '-execdir', '-ok', '-okdir'];

    /**
     * Whether the command reads the files of each folder it is given.
     *
     * @param  CommandSegment  $segment
     * @param  bool  $isHandedOn  whether the line gives names to another command with xargs
     * @return bool
     */
    public static function walks(CommandSegment $segment, bool $isHandedOn): bool
    {
        $words = [...$segment->programName()];

        foreach ($segment->arguments as $argument) {
            array_push($words, ...self::literalOf($argument));
        }

        if (self::runs($words, self::GREPS)) {
            return self::isRecursive($words);
        }

        if (self::runs($words, self::DEEP_SEARCHES)) {
            return self::readsHidden($words);
        }

        if (self::runs($words, ['diff'])) {
            return in_array('--recursive', $words, true) || self::hasFlag($words, 'r', 'UCIxXSF');
        }

        return self::runs($words, ['find'])
            && ($isHandedOn || array_intersect($words, self::FIND_ACTIONS) !== []);
    }

    /**
     * The word of the argument, when it is written out.
     *
     * @param  Argument  $argument
     * @return list<string>
     */
    private static function literalOf(Argument $argument): array
    {
        return [...$argument->literal()];
    }

    /**
     * Whether one of the words is one of the programs.
     *
     * @param  list<string>  $words
     * @param  list<string>  $programs
     * @return bool
     */
    private static function runs(array $words, array $programs): bool
    {
        return array_intersect(array_map(basename(...), $words), $programs) !== [];
    }

    /**
     * Whether a grep goes through folders, or a git grep reads files git does not keep.
     *
     * @param  list<string>  $words
     * @return bool
     */
    private static function isRecursive(array $words): bool
    {
        $isUntracked = self::runs($words, ['git'])
            && array_intersect($words, ['--no-index', '--untracked']) !== [];

        $place = array_search('-d', $words, true);
        $recurses = $place !== false && ($words[$place + 1] ?? '') === 'recurse';

        return $isUntracked
            || $recurses
            || array_intersect($words, self::RECURSIVE_OPTIONS) !== []
            || self::hasFlag($words, 'rR', 'efmABCdD');
    }

    /**
     * Whether a deep search is told to read hidden files.
     *
     * @param  list<string>  $words
     * @return bool
     */
    private static function readsHidden(array $words): bool
    {
        $options = array_map(static fn (string $word): string => explode('=', $word, 2)[0], $words);

        return array_intersect($options, self::HIDDEN_OPTIONS) !== []
            || self::hasFlag($words, 'ug.', 'tTefABCmMEjd');
    }

    /**
     * Whether a group of short options holds one of the flags before one that takes a value.
     *
     * @param  list<string>  $words
     * @param  string  $flags
     * @param  string  $withValue  the options that take what follows them as their value
     * @return bool
     */
    private static function hasFlag(array $words, string $flags, string $withValue): bool
    {
        return array_any($words, static function (string $word) use ($flags, $withValue): bool {
            if (! str_starts_with($word, '-') || str_starts_with($word, '--')) {
                return false;
            }

            $group = substr($word, 1);
            $options = substr($group, 0, strcspn($group, $withValue));

            return strpbrk($options, $flags) !== false;
        });
    }
}
