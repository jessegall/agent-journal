<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\Option;
use App\Engine\Parsing\MatchRemover;
use App\Engine\Sessions\MessageKeyFilter;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Lines\Dto\CommandSegment;
use Domain\Chat\Dto\PreviewLine;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Str;

/**
 * Turns what an agent ran into the few safe words a chat shows of it: a known tool's words or a known program's
 * name, never its input, its paths or what it answered. Only a command that runs shows its arguments, without a key.
 */
#[Scoped]
final readonly class MarkPreviewFilter
{
    /**
     * The longest title a line holds.
     */
    private const int TITLE_LENGTH_LIMIT = 120;

    /**
     * What a command that carries a password or a token looks like: a word for one with a value, or a login in an address.
     */
    private const string SENSITIVE = '~(?:passw(?:or)?d|passphrase|secret|token|credential|bearer|api[_-]?key|authorization)|://[^/\s]+@~i';

    /**
     * The programs whose names a chat may show; any other shows as a command.
     */
    private const array KNOWN_EXECUTABLES = [
        'cat',
        'cd',
        'composer',
        'cp',
        'curl',
        'diff',
        'docker',
        'echo',
        'find',
        'git',
        'grep',
        'head',
        'jq',
        'journal',
        'ls',
        'make',
        'mkdir',
        'mv',
        'node',
        'npm',
        'npx',
        'php',
        'pwd',
        'rg',
        'rm',
        'sed',
        'sh',
        'sort',
        'tail',
        'touch',
        'wc',
    ];

    /**
     * The program that only goes to a folder, which says nothing of what the command does.
     */
    private const string FOLDER_CHANGE = 'cd';

    /**
     * The longest muted subject a line holds.
     */
    private const int SUBJECT_LENGTH_LIMIT = 64;

    public function __construct(private ShellLineReader $reader, private ToolLabelReader $labels) {}

    /**
     * The line of a tool an agent requested: its words when the journal or a driver has them for the tool, else a plain word.
     */
    public function toolLine(string $toolName): PreviewLine
    {
        $label = $this->labels->knownLabelOf($toolName)->getOrCall(self::unknownToolWord(...));

        return $this->lineOf($label);
    }

    /**
     * A title as a line may show it: control characters taken out and cut to its limit.
     */
    public function title(string $title): string
    {
        return mb_substr(self::cleaned($title), 0, self::TITLE_LENGTH_LIMIT);
    }

    /**
     * A muted subject as a line may show it: control characters taken out and cut to its limit.
     */
    public function subject(string $subject): string
    {
        return mb_substr(self::cleaned($subject), 0, self::SUBJECT_LENGTH_LIMIT);
    }

    /**
     * The name of the program a command runs first, the way into its folder left out; none for one the chat does not know.
     *
     * @param  string  $command
     * @return Option<string>
     */
    public function programNameOf(string $command): Option
    {
        $segments = $this->reader->read($command)->segments;
        $first = array_find($segments, self::doesMoreThanChangeFolder(...)) ?? $segments[0] ?? null;

        return Option::fromValue($first)->flatMap(self::baseNameIn(...))->filter(self::isKnownExecutable(...));
    }

    /**
     * The line of a command an agent ran: the name of its first program when it is a known one, else a plain word.
     */
    private function commandLine(string $command): PreviewLine
    {
        $title = $this->programNameOf($command)->getOrCall(
            static fn (): string => __('chat.mark_preview_filter.command'),
        );

        return $this->lineOf($title);
    }

    /**
     * The line of a command while it runs: its program with what follows beside it on one line, the way into its folder left
     * out; the safe name of the program alone when the command holds what looks like a key or a password.
     */
    public function runningLine(string $command): PreviewLine
    {
        if (! MessageKeyFilter::allows($command) || preg_match(self::SENSITIVE, $command) === 1) {
            return $this->commandLine($command);
        }

        $segments = $this->reader->read($command)->segments;
        $first = array_find($segments, self::doesMoreThanChangeFolder(...)) ?? $segments[0] ?? null;
        $executable = Option::fromValue($first)->flatMap(self::executableOf(...));

        foreach ($executable as $program) {
            $arguments = Str::squish(substr($command, $first->program->get()->span->end));
            $shown = mb_substr(self::cleaned($arguments), 0, self::TITLE_LENGTH_LIMIT);

            return new PreviewLine($this->title(self::baseNameOf($program)), Option::fromValue($shown));
        }

        return $this->commandLine($command);
    }

    /**
     * Whether the program is one whose name a line may show.
     */
    private static function isKnownExecutable(string $executable): bool
    {
        return in_array($executable, self::KNOWN_EXECUTABLES, true);
    }

    /**
     * A line of the title alone, its control characters taken out and cut to its limit.
     */
    private function lineOf(string $title): PreviewLine
    {
        return new PreviewLine($this->title($title));
    }

    /**
     * The plain word a tool shows as when nothing names it.
     */
    private static function unknownToolWord(): string
    {
        return __('chat.mark_preview_filter.tool');
    }

    /**
     * The text without its control characters.
     */
    private static function cleaned(string $text): string
    {
        return MatchRemover::remove('/[\x00-\x1F\x7F]/u', $text);
    }

    /**
     * The program the segment runs, when it is written out.
     *
     * @param  CommandSegment  $segment
     * @return Option<string>
     */
    private static function executableOf(CommandSegment $segment): Option
    {
        return $segment->programName();
    }

    /**
     * Whether the segment does more than go to a folder.
     */
    private static function doesMoreThanChangeFolder(CommandSegment $segment): bool
    {
        return self::baseNameIn($segment)
            ->filter(static fn (string $name): bool => $name === self::FOLDER_CHANGE)
            ->isEmpty();
    }

    /**
     * The name of the program the segment runs, without its folder; none when it is not written out.
     *
     * @param  CommandSegment  $segment
     * @return Option<string>
     */
    private static function baseNameIn(CommandSegment $segment): Option
    {
        return self::executableOf($segment)->map(self::baseNameOf(...));
    }

    /**
     * The name of a program without the folder it was run from.
     */
    private static function baseNameOf(string $executable): string
    {
        return basename($executable);
    }
}
