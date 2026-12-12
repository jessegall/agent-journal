<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * What an agent of the profile may use. An empty list allows everything of its sort.
 */
final class ProfileAccessData extends JournalData
{
    /**
     * The journal tools no profile takes away, or its agent could not talk to the user or wait.
     */
    private const array KEPT_JOURNAL_TOOLS = [
        'agents_await',
        'message_reactions_add',
        'messages_create',
        'messages_read',
    ];

    /**
     * The journal tool that runs a command, which counts as the shell.
     */
    private const string PROCESS_TOOL = 'processes_start';

    /**
     * @param  list<ToolType>  $tools  what the program's own tools may do
     * @param  list<string>  $journalTools  names of the journal's tools, such as scripts_update
     * @param  list<string>  $folders  the folders whose files it may change, from the root of the project
     */
    public function __construct(
        public readonly array $tools = [],
        public readonly array $journalTools = [],
        public readonly array $folders = [],
    ) {}

    /**
     * Why the call is refused; none when the profile allows it.
     *
     * @return Option<string>
     */
    public function refusalOf(HookCall $call): Option
    {
        if ($call->toolType === ToolType::Journal) {
            return $this->refusalOfJournalTool(JournalTool::nameOf($call->toolName));
        }

        return $this->refusalOfTool($call->toolType)->orElse($this->refusalOfFiles($call->targetFiles));
    }

    /**
     * The access with each folder written one way: without a slash or a dot around it.
     */
    public function withPlainFolders(): self
    {
        $folders = new Collection($this->folders)->map(self::plainFolder(...))->filter()->values()->all();

        return new self($this->tools, $this->journalTools, $folders);
    }

    /**
     * The folder without empty parts and dots on their own; empty for the project itself.
     */
    private static function plainFolder(string $folder): string
    {
        $segments = explode('/', trim($folder));

        return implode('/', array_diff($segments, ['', '.']));
    }

    /**
     * Why the journal tool is refused; none when the profile allows it.
     *
     * @return Option<string>
     */
    private function refusalOfJournalTool(string $name): Option
    {
        if (in_array($name, self::KEPT_JOURNAL_TOOLS, true)) {
            return None::create();
        }

        $isOutsideList = $this->journalTools !== [] && ! in_array($name, $this->journalTools, true);

        if ($isOutsideList) {
            $allowed = implode(', ', $this->journalTools);

            return new Some("Your profile does not allow the journal tool {$name}. It allows {$allowed}.");
        }

        if ($name === self::PROCESS_TOOL) {
            return $this->refusalOfTool(ToolType::Shell);
        }

        return None::create();
    }

    /**
     * Why a tool of the type is refused; none when the profile allows it.
     *
     * @return Option<string>
     */
    private function refusalOfTool(ToolType $type): Option
    {
        $isAllowed = $this->tools === [] || in_array($type, $this->tools, true);

        if ($isAllowed) {
            return None::create();
        }

        $labels = array_map(static fn (ToolType $allowed): string => $allowed->label(), $this->tools);
        $allowed = Arr::join($labels, ', ', ' and ');

        return new Some("Your profile does not allow {$type->label()}. It allows {$allowed}.");
    }

    /**
     * Why changing the files is refused, naming the first one outside the folders; none when all lie inside.
     *
     * @param  list<string>  $files
     * @return Option<string>
     */
    private function refusalOfFiles(array $files): Option
    {
        if ($this->folders === []) {
            return None::create();
        }

        $folders = Arr::join($this->folders, ', ', ' and ');
        $outside = array_find($files, $this->isOutsideFolders(...));

        return Option::fromValue($outside)
            ->map(static fn (string $file): string => "Your profile lets you change files in {$folders} only, not {$file}.");
    }

    /**
     * Whether the file lies in none of the folders.
     */
    private function isOutsideFolders(string $file): bool
    {
        return ! array_any($this->folders, static fn (string $folder): bool => str_starts_with($file, "{$folder}/"));
    }
}
