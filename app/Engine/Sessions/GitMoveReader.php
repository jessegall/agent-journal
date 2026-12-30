<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Enums\GitMoveType;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Lines\Dto\Argument;
use App\Engine\Shell\Lines\Dto\CommandSegment;
use App\Engine\Shell\Lines\Enums\Action;

/**
 * Reads whether the files a shell line changed were brought in by Git.
 */
final readonly class GitMoveReader
{
    /**
     * The program that follows each command of a wrapped line.
     */
    private const string WRAPPER = 'journal-command-executor';

    /**
     * The options of Git that take a value as the word after them.
     */
    private const array VALUED_OPTIONS = ['-C', '-c', '--git-dir', '--work-tree', '--namespace'];

    /**
     * The words after `git stash` that leave the files as they are.
     */
    private const array STASH_LOOKS = ['list', 'show', 'drop', 'clear', 'create', 'store'];

    /**
     * The Git command of the line that moved files; none when it has none or another part of the line writes files too.
     *
     * @param  ShellLineReader  $lines
     * @param  string  $command
     * @return Option<GitMoveType>
     */
    public static function read(ShellLineReader $lines, string $command): Option
    {
        if (! str_contains($command, 'git')) {
            return new None();
        }

        $found = new None();

        foreach ($lines->read($command)->segments as $segment) {
            $type = self::typeOf($segment);

            if ($type->isEmpty() && self::writesFiles($segment)) {
                return new None();
            }

            $found = $found->orElse($type);
        }

        return $found;
    }

    /**
     * The type of the Git command the segment runs; none for any other command.
     *
     * @param  CommandSegment  $segment
     * @return Option<GitMoveType>
     */
    private static function typeOf(CommandSegment $segment): Option
    {
        $words = array_map(
            static fn (Argument $word): string => $word->literal()->getOrElse(''),
            $segment->wordsBehindWrappers(),
        );

        if (($words[0] ?? '') === self::WRAPPER) {
            array_shift($words);
        }

        if (($words[0] ?? '') === '--detach') {
            array_shift($words);
        }

        if (array_shift($words) !== 'git') {
            return new None();
        }

        while ($words !== [] && str_starts_with($words[0], '-')) {
            $option = array_shift($words);

            if (in_array($option, self::VALUED_OPTIONS, true)) {
                array_shift($words);
            }
        }

        $after = $words[1] ?? '';

        return match ($words[0] ?? '') {
            'merge' => new Some(GitMoveType::Merge),
            'checkout', 'switch', 'restore', 'reset' => new Some(GitMoveType::Checkout),
            'rebase' => new Some(GitMoveType::Rebase),
            'pull' => new Some(GitMoveType::Pull),
            'cherry-pick' => new Some(GitMoveType::CherryPick),
            'stash' => self::stashMove($after),
            default => new None(),
        };
    }

    /**
     * Whether the segment writes, edits or deletes files.
     */
    private static function writesFiles(CommandSegment $segment): bool
    {
        return array_any(
            $segment->does->actions,
            static fn (Action $action): bool => in_array($action, [Action::Write, Action::Edit, Action::Delete], true),
        );
    }

    /**
     * The move of a stash that changes something.
     *
     * @param  string  $after
     * @return Option<GitMoveType>
     */
    private static function stashMove(string $after): Option
    {
        if (in_array($after, self::STASH_LOOKS, true)) {
            return new None();
        }

        return new Some(GitMoveType::Stash);
    }
}
