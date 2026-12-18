<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Enums\HookType;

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
     * The key of the reason a session started, such as startup, resume or compact.
     */
    private const string SESSION_SOURCE = 'source';

    /**
     * The reason a session started when the program resumed an earlier one.
     */
    private const string RESUME_SOURCE = 'resume';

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
     * The event the journal answers: a session start that resumes the same session is a resume, as the session keeps
     * everything it was given at its start.
     */
    public function callEvent(): string
    {
        if ($this->isResume()) {
            return HookType::SessionResumed->value;
        }

        return $this->eventName();
    }

    /**
     * Whether it is resume.
     */
    private function isResume(): bool
    {
        return $this->eventName() === HookType::SessionStarted->value
            && $this->line->text(self::SESSION_SOURCE) === self::RESUME_SOURCE;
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
}
