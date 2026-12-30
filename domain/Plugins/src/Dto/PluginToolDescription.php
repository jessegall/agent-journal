<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Attributes\RawData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Plugins\Enums\PluginToolRun;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Support\DeclaredValue;
use Domain\Plugins\Support\ToolFieldSchema;

/**
 * A tool a plugin declares for the agents of a project: its name and what it does, the fields it takes, how it runs and
 * the command that runs in a container of its own.
 */
final readonly class PluginToolDescription
{
    /**
     * What a command may hold in place of a value: the folder of the project, the list of files that changed, and the
     * file with the fields the agent gave.
     */
    public const string PROJECT = '{project}';

    public const string CHANGES = '{changes}';

    public const string INPUT = '{input}';

    /**
     * The folder with the files of the project the agent named, and nothing else of it.
     */
    public const string FILES = '{files}';

    /**
     * The folder with the copy of the project the calling agent works in, to read.
     */
    public const string COPY = '{copy}';

    /**
     * The folder the plugin keeps in the project from one call to the next.
     */
    public const string DATA = '{data}';

    /**
     * The report of the newest scan of the whole project, in the plugin's folder.
     */
    public const string REPORT = '{report}';

    /**
     * The id of the calling agent, the ids of the agents at work in the project, and the id of the project.
     */
    public const string AGENT = '{agent}';

    public const string AGENTS = '{agents}';

    public const string PROJECT_ID = '{projectId}';

    /**
     * The field that says whether a check reads what changed or the whole project.
     */
    private const string REACH_FIELD = 'reach';

    /**
     * The most characters of the whole name: with the name of the journal's server before it a model takes 64.
     */
    private const int NAME_LIMIT = 48;

    private const int TITLE_LIMIT = 80;

    private const int DESCRIPTION_LIMIT = 1_000;

    /**
     * The most bytes of the fields as JSON, as every agent of the project reads them.
     */
    private const int INPUT_BYTES_LIMIT = 10_000;

    /**
     * What stands in a refusal for a tool without an id, which no id can be.
     */
    private const string UNNAMED = '?';

    private const string ID_PATTERN = '/^[a-z][a-z0-9_]{0,39}$/';

    private const array KNOWN_FIELDS = ['id', 'title', 'description', 'input', 'runs', 'command', 'files'];

    /**
     * @param  string  $id  its name within the plugin
     * @param  string  $name  its name among all tools
     * @param  string  $title
     * @param  string  $description
     * @param  array<string, mixed>  $input  the JSON Schema of its fields
     * @param  PluginToolRun  $runs
     * @param  non-empty-list<string>  $command
     * @param  Option<string>  $filesField  the field in which the agent names files of the project; none for a tool that
     *                                      reads none
     */
    private function __construct(
        public string $id,
        public string $name,
        public string $title,
        public string $description,
        #[RawData('a JSON schema as the plugin wrote it')]
        public array $input,
        public PluginToolRun $runs,
        public array $command,
        public Option $filesField = new None(),
    ) {}

    /**
     * The input schema as it is given out, its properties an object also when there are none.
     *
     * @return array<string, mixed>
     */
    public function inputSchema(): array
    {
        $properties = $this->input['properties'] ?? [];

        return [
            ...$this->input,
            'properties' => $properties === [] ? (object) [] : $properties,
        ];
    }

    /**
     * The tool as the manifest of the plugin declares it; refused with a field the journal does not know, or a name, a
     * text, fields or a command of another shape.
     */
    public static function declared(mixed $declared, string $pluginKey): self
    {
        $fields = is_array($declared) ? $declared : [];
        $id = is_string($fields['id'] ?? null) ? $fields['id'] : self::UNNAMED;
        $name = "{$pluginKey}_{$id}";

        $run = Option::fromArraysValue($fields, 'runs')
            ->filter(is_string(...))
            ->flatMap(static fn (string $runs): Option => Option::fromValue(PluginToolRun::tryFrom($runs)));

        $isDeclared = array_diff(array_keys($fields), self::KNOWN_FIELDS) === []
            && preg_match(self::ID_PATTERN, $id) === 1
            && strlen($name) <= self::NAME_LIMIT
            && DeclaredValue::isText($fields['title'] ?? null, self::TITLE_LIMIT)
            && DeclaredValue::isText($fields['description'] ?? null, self::DESCRIPTION_LIMIT)
            && self::isInput($fields['input'] ?? null)
            && $run->filter(self::isCommand($fields['command'] ?? null, ?))->isDefined()
            && self::namesFilesWell($fields, $run);

        if (! $isDeclared) {
            throw PluginRefused::invalidTool($id);
        }

        return new self(
            $id,
            $name,
            $fields['title'],
            $fields['description'],
            $fields['input'],
            $run->get(),
            $fields['command'],
            Option::fromArraysValue($fields, 'files'),
        );
    }

    /**
     * Whether its command names the placeholder.
     */
    public function takes(string $placeholder): bool
    {
        return str_contains(implode(' ', $this->command), $placeholder);
    }

    /**
     * What the plugin says a field holds when the agent leaves it out.
     *
     * @param  string  $field
     * @return Option<mixed>
     */
    public function defaultOf(string $field): Option
    {
        return Option::fromValue($this->input['properties'][$field] ?? null)
            ->filter(is_array(...))
            ->flatMap(static fn (array $schema): Option => Option::fromValue($schema['default'] ?? null));
    }

    /**
     * The names of the fields it takes.
     *
     * @return list<string>
     */
    public function fieldNames(): array
    {
        $properties = Option::fromArraysValue($this->input, 'properties')->getOrElse([]);

        return array_map(strval(...), array_keys($properties));
    }

    /**
     * What a tool that runs as a check reads: what the fields say, else the default the plugin names, else the whole
     * project.
     *
     * @param  array<string, mixed>  $fields
     * @return RunReach
     */
    public function reachOf(array $fields): RunReach
    {
        return Option::fromValue($fields[self::REACH_FIELD] ?? null)
            ->orElse($this->defaultOf(self::REACH_FIELD))
            ->filter(is_string(...))
            ->flatMap(static fn (string $given): Option => Option::fromValue(RunReach::tryFrom($given)))
            ->getOrElse(RunReach::Project);
    }

    /**
     * Whether the tool names the field with the files it reads just when its command has a place for them: a list among its
     * fields, of a tool the agent waits for.
     *
     * @param  array<array-key, mixed>  $fields
     * @param  Option<PluginToolRun>  $run
     * @return bool
     */
    private static function namesFilesWell(array $fields, Option $run): bool
    {
        $field = $fields['files'] ?? null;
        $isTaken = is_array($fields['command'] ?? null) && str_contains(implode(' ', $fields['command']), self::FILES);

        if ($field === null) {
            return ! $isTaken;
        }

        return $isTaken
            && is_string($field)
            && ($fields['input']['properties'][$field]['type'] ?? null) === 'array'
            && $run->isSameAs(new Some(PluginToolRun::Now));
    }

    /**
     * Whether the value describes the fields of an object, in no more bytes than every agent can read.
     */
    private static function isInput(mixed $value): bool
    {
        return ToolFieldSchema::isInput($value)
            && strlen((string) json_encode($value)) <= self::INPUT_BYTES_LIMIT;
    }

    /**
     * Whether the value is a command for a tool that runs so: one that runs as a check reads the project, and one the
     * agent waits for gets nothing but its fields.
     */
    private static function isCommand(mixed $value, PluginToolRun $run): bool
    {
        if (! DeclaredValue::isCommand($value)) {
            return false;
        }

        $line = implode(' ', $value);

        if ($run->is(PluginToolRun::Process)) {
            return str_contains($line, self::PROJECT);
        }

        return ! str_contains($line, self::PROJECT) && ! str_contains($line, self::CHANGES);
    }
}
