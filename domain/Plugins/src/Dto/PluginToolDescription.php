<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Options\Option;
use Domain\Plugins\Enums\PluginToolRun;
use Domain\Plugins\Exceptions\PluginRefused;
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
     * The most characters of the whole name: with the name of the journal's server before it a model takes 64.
     */
    private const int NAME_LIMIT = 48;

    private const int TITLE_LIMIT = 80;

    private const int DESCRIPTION_LIMIT = 1_000;

    /**
     * The most bytes of the fields as JSON, as every agent of the project reads them.
     */
    private const int INPUT_BYTES_LIMIT = 10_000;

    private const int COMMAND_LIMIT = 20;

    /**
     * What stands in a refusal for a tool without an id, which no id can be.
     */
    private const string UNNAMED = '?';

    private const string ID_PATTERN = '/^[a-z][a-z0-9_]{0,39}$/';

    private const array KNOWN_FIELDS = ['id', 'title', 'description', 'input', 'runs', 'command'];

    /**
     * @param  string  $id  its name within the plugin
     * @param  string  $name  its name among all tools
     * @param  string  $title
     * @param  string  $description
     * @param  array<string, mixed>  $input  the JSON Schema of its fields
     * @param  PluginToolRun  $runs
     * @param  non-empty-list<string>  $command
     */
    private function __construct(
        public string $id,
        public string $name,
        public string $title,
        public string $description,
        public array $input,
        public PluginToolRun $runs,
        public array $command,
    ) {}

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
            && self::isText($fields['title'] ?? null, self::TITLE_LIMIT)
            && self::isText($fields['description'] ?? null, self::DESCRIPTION_LIMIT)
            && self::isInput($fields['input'] ?? null)
            && $run->filter(self::isCommand($fields['command'] ?? null, ?))->isDefined();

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
        );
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
     * Whether the value is a text of at most so many characters.
     */
    private static function isText(mixed $value, int $limit): bool
    {
        return is_string($value) && filled($value) && mb_strlen($value) <= $limit;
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
        $isList = is_array($value)
            && $value !== []
            && array_is_list($value)
            && count($value) <= self::COMMAND_LIMIT
            && array_all($value, self::isText(?, self::TITLE_LIMIT));

        if (! $isList || str_contains($value[0], '{')) {
            return false;
        }

        $line = implode(' ', $value);

        if ($run->is(PluginToolRun::Process)) {
            return str_contains($line, self::PROJECT);
        }

        return ! str_contains($line, self::PROJECT) && ! str_contains($line, self::CHANGES);
    }
}
