<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Parsing\Dto\CommandSegment;
use App\Engine\Shell\Parsing\Dto\ShellLine;
use App\Engine\Shell\Scripts\ScriptPath;

/**
 * Reads the folder each command of a shell line runs in: a cd in the line moves the commands after it, and one between
 * parentheses holds until they close.
 */
final class LineFolderReader
{
    /**
     * The command that moves the shell to another folder.
     */
    private const string CHANGE_FOLDER = 'cd';

    /**
     * The folders the shell returns to, one for each parenthesis that is still open.
     *
     * @var list<string>
     */
    private array $foldersOutside = [];

    private function __construct(private string $folder) {}

    /**
     * The folder of each command of the line, in the order of its segments.
     *
     * @param  ShellLine  $line
     * @param  string  $startFolder
     * @return list<string>
     */
    public static function read(ShellLine $line, string $startFolder): array
    {
        $reader = new self($startFolder);
        $folders = [];

        foreach ($line->segments as $index => $segment) {
            $reader->followParentheses(self::textBefore($line, $index));

            $folders[] = $reader->folder;

            $reader->follow($segment);
        }

        return $folders;
    }

    /**
     * The text between the command and the one before it, which holds the parentheses that open and close there. A
     * command inside another, as between $( and ), counts from the start of the outer one.
     */
    private static function textBefore(ShellLine $line, int $index): string
    {
        $start = $line->segments[$index]->span->start;
        $from = 0;

        foreach (Option::fromArraysValue($line->segments, $index - 1) as $previous) {
            $isAround = $previous->span->end > $start;
            $from = $isAround ? $previous->span->start : $previous->span->end;
        }

        return substr($line->source, $from, $start - $from);
    }

    /**
     * Keeps the folder at each parenthesis that opens, and returns to it where that one closes.
     */
    private function followParentheses(string $text): void
    {
        foreach (str_split($text) as $character) {
            if ($character === '(') {
                $this->foldersOutside[] = $this->folder;
            } elseif ($character === ')') {
                $this->folder = array_pop($this->foldersOutside) ?? $this->folder;
            }
        }
    }

    /**
     * Moves to the folder a cd names; any other command leaves the shell where it stands.
     */
    private function follow(CommandSegment $segment): void
    {
        if ($segment->programName()->select(self::CHANGE_FOLDER)->isEmpty()) {
            return;
        }

        foreach (self::targetOf($segment) as $target) {
            $this->folder = ScriptPath::from($target, new Some($this->folder));
        }
    }

    /**
     * The folder a cd names, past its options; none for one without a folder or whose folder is known only when it runs.
     *
     * @param  CommandSegment  $segment
     * @return Option<string>
     */
    private static function targetOf(CommandSegment $segment): Option
    {
        foreach ($segment->arguments as $argument) {
            if ($argument->literal()->filter(self::isOption(...))->isEmpty()) {
                return $argument->literal();
            }
        }

        return new None();
    }

    /**
     * Whether the word is an option.
     */
    private static function isOption(string $word): bool
    {
        return str_starts_with($word, '-');
    }
}
