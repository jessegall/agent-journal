<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Drivers\HookCall;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The JSON a program sends a hook: the event, the tool, the shell tool's command and what the tool answered.
 */
final readonly class HookPayload
{
    /**
     * The event.
     */
    private const string EVENT = 'hook_event_name';

    /**
     * The tool name.
     */
    private const string TOOL_NAME = 'tool_name';

    /**
     * The field that holds the identity of the native child a subagent hook is about.
     */
    private const string AGENT_ID = 'agent_id';

    /**
     * The field that holds the kind of native child a subagent hook is about.
     */
    private const string AGENT_TYPE = 'agent_type';

    /**
     * The field that holds the program's own session.
     */
    private const string SESSION_ID = 'session_id';

    /**
     * The current folder.
     */
    private const string CURRENT_FOLDER = 'cwd';

    /**
     * The shell tool.
     */
    private const string SHELL_TOOL = 'Bash';

    /**
     * The tool input.
     */
    private const string TOOL_INPUT = 'tool_input';

    /**
     * The command.
     */
    private const string COMMAND = 'command';

    /**
     * The tool use id.
     */
    private const string TOOL_USE_ID = 'tool_use_id';

    /**
     * The tool response.
     */
    private const string TOOL_RESPONSE = 'tool_response';

    /**
     * The file path.
     */
    private const string FILE_PATH = 'filePath';

    /**
     * The patch.
     */
    private const string PATCH = 'structuredPatch';

    /**
     * The patch lines.
     */
    private const string PATCH_LINES = 'lines';

    /**
     * The change type.
     */
    private const string CHANGE_TYPE = 'type';

    /**
     * The created.
     */
    private const string CREATED = 'create';

    /**
     * The content.
     */
    private const string CONTENT = 'content';

    /**
     * The stdout.
     */
    private const string STDOUT = 'stdout';

    /**
     * The stderr.
     */
    private const string STDERR = 'stderr';

    public function __construct(private JsonLine $line) {}

    /**
     * Makes a payload from the decoded hook input.
     *
     * @param  array<string, mixed>  $values
     * @return self
     */
    public static function fromArray(array $values): self
    {
        return new self(JsonLine::fromArray($values));
    }

    /**
     * The hook's event, such as PreToolUse.
     */
    public function eventName(): string
    {
        return $this->line->text(self::EVENT);
    }

    /**
     * The identity of the native child the hook is about; empty when it is about none.
     */
    public function agentId(): string
    {
        return $this->line->text(self::AGENT_ID);
    }

    /**
     * The kind of native child the hook is about; empty when the program does not say.
     */
    public function agentType(): string
    {
        return $this->line->text(self::AGENT_TYPE);
    }

    /**
     * The program's own session; empty when the program does not say.
     */
    public function sessionId(): string
    {
        return $this->line->text(self::SESSION_ID);
    }

    /**
     * The folder the agent is in; empty when the program does not say.
     */
    public function currentFolder(): string
    {
        return $this->line->text(self::CURRENT_FOLDER);
    }

    /**
     * The tool the hook is about; empty when it is about none.
     */
    public function toolName(): string
    {
        return $this->line->text(self::TOOL_NAME);
    }

    /**
     * Whether the hook is about the shell tool.
     */
    public function isShellTool(): bool
    {
        return $this->toolName() === self::SHELL_TOOL;
    }

    /**
     * The command the shell tool was given.
     */
    public function shellCommand(): string
    {
        return $this->line->text(self::TOOL_INPUT, self::COMMAND);
    }

    /**
     * The text the tool was given under the key; empty when the input holds no text there.
     */
    public function toolInputText(string $key): string
    {
        return $this->line->text(self::TOOL_INPUT, $key);
    }

    /**
     * The path of the file an edit tool changed, as its answer names it; empty when it names none.
     */
    public function editedFilePath(): string
    {
        return $this->line->text(self::TOOL_RESPONSE, self::FILE_PATH);
    }

    /**
     * The lines of the patch an edit tool answered with, each starting with + for an added line, - for a removed one
     * or a space for one that stayed; a file it created is all added lines; none when it answered no change.
     *
     * @return list<string>
     */
    public function patchLines(): array
    {
        if ($this->isCreatedFile()) {
            return $this->createdLines();
        }

        $lines = [];

        foreach ($this->line->entries(self::TOOL_RESPONSE, self::PATCH) as $hunk) {
            $lines = [
                ...$lines,
                ...$hunk->texts(self::PATCH_LINES),
            ];
        }

        return $lines;
    }

    /**
     * Whether the edit tool answered that it created the file.
     */
    public function isCreatedFile(): bool
    {
        return $this->line->text(self::TOOL_RESPONSE, self::CHANGE_TYPE) === self::CREATED;
    }

    /**
     * Everything the tool was given, as JSON text.
     */
    public function toolInputJson(): string
    {
        return $this->line->jsonText(self::TOOL_INPUT);
    }

    /**
     * Everything the tool answered, as JSON text.
     */
    public function responseJson(): string
    {
        return $this->line->jsonText(self::TOOL_RESPONSE);
    }

    /**
     * The id the driver gave the tool call; none when it gave none, or a blank one.
     *
     * @return Option<string>
     */
    public function toolCallId(): Option
    {
        return HookCall::driverId($this->line->text(self::TOOL_USE_ID));
    }

    /**
     * The tool's response when it is one text.
     */
    public function responseText(): string
    {
        return $this->line->text(self::TOOL_RESPONSE);
    }

    /**
     * What the tool's response says it printed on standard output.
     */
    public function responseStdout(): string
    {
        return $this->line->text(self::TOOL_RESPONSE, self::STDOUT);
    }

    /**
     * What the tool's response says it printed on standard error.
     */
    public function responseStderr(): string
    {
        return $this->line->text(self::TOOL_RESPONSE, self::STDERR);
    }

    /**
     * What the tool printed: its one text, or its output and its errors. An answer of a shape the journal does not know
     * is given whole, as JSON text; none when the tool printed nothing.
     *
     * @return Option<string>
     */
    public function printedText(): Option
    {
        if ($this->isUnknownResponse()) {
            return new Some($this->responseJson());
        }

        $printed = implode("\n", [$this->responseText(), $this->responseStdout(), $this->responseStderr()]);

        return Option::fromValue(trim($printed), '');
    }

    /**
     * Whether the tool answered with values, and none of them is what it printed.
     */
    private function isUnknownResponse(): bool
    {
        $keys = $this->line->keys(self::TOOL_RESPONSE);

        return $keys !== [] && array_intersect($keys, [self::STDOUT, self::STDERR]) === [];
    }

    /**
     * The lines of a file an edit tool created, each marked as added.
     *
     * @return list<string>
     */
    private function createdLines(): array
    {
        $content = $this->line->text(self::TOOL_RESPONSE, self::CONTENT);
        $lines = explode("\n", rtrim($content, "\n"));

        return array_map(static fn (string $line): string => "+{$line}", $lines);
    }
}
