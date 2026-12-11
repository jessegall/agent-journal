<?php

declare(strict_types=1);

namespace App\Drivers;

/**
 * The JSON a program sends a hook: the event, the tool, the shell tool's command and what the tool answered.
 */
final readonly class HookPayload
{
    private const string EVENT = 'hook_event_name';

    private const string TOOL_NAME = 'tool_name';

    private const string SHELL_TOOL = 'Bash';

    private const string TOOL_INPUT = 'tool_input';

    private const string COMMAND = 'command';

    private const string TOOL_USE_ID = 'tool_use_id';

    private const string TOOL_RESPONSE = 'tool_response';

    private const string STDOUT = 'stdout';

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
     * The id of the tool call.
     */
    public function toolCallId(): string
    {
        return $this->line->text(self::TOOL_USE_ID);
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
}
