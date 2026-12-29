<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Exceptions\HookPayloadInvalid;
use App\Engine\Drivers\Dto\ToolFailure;
use App\Engine\Drivers\Dto\WebPage;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Enums\HookType;
use Illuminate\Support\Str;

/**
 * The JSON a driver sends a hook: the event, the tool, the shell tool's command and what the tool answered.
 */
final readonly class HookPayload
{
    private const string EVENT = 'hook_event_name';

    /**
     * The event Claude reports a failed tool with, in place of the one of a finished tool.
     */
    private const string TOOL_FAILURE_EVENT = 'PostToolUseFailure';

    /**
     * What a failed tool says of its failure, for a command its code and what it printed.
     */
    private const string ERROR = 'error';

    private const string TOOL_NAME = 'tool_name';

    /**
     * The field that holds the identity of the native child a native agent hook is about.
     */
    private const string AGENT_ID = 'agent_id';

    /**
     * The field that holds the kind of native child a native agent hook is about.
     */
    private const string AGENT_TYPE = 'agent_type';

    /**
     * The types Claude and Codex give a native child that was started for no job in particular.
     */
    private const array GENERAL_AGENT_TYPES = ['general-purpose', 'default'];

    /**
     * The field of a tool's response that holds the identity of the native child the tool started.
     */
    private const string DISPATCHED_AGENT_ID = 'agentId';

    /**
     * The field of a tool's input that holds the work a native child is given.
     */
    private const string PROMPT = 'prompt';

    /**
     * The field that holds the driver's own session.
     */
    private const string SESSION_ID = 'session_id';

    private const string CURRENT_FOLDER = 'cwd';

    private const string TOOL_INPUT = 'tool_input';

    private const string COMMAND = 'command';

    private const string TOOL_USE_ID = 'tool_use_id';

    private const string TOOL_RESPONSE = 'tool_response';

    /**
     * The key of the reason a session started, such as startup, resume or compact.
     */
    private const string SESSION_SOURCE = 'source';

    /**
     * The reason a session started when the driver resumed an earlier one.
     */
    private const string RESUME_SOURCE = 'resume';

    /**
     * The field that says whether the tool succeeded.
     */
    private const string SUCCESS = 'success';

    /**
     * The field a tool of a server sets when its response says why it failed.
     */
    private const string IS_ERROR = 'isError';

    private const string STDOUT = 'stdout';

    private const string STDERR = 'stderr';

    /**
     * The field that holds the answers of a search on the web.
     */
    private const string RESULTS = 'results';

    /**
     * The field that holds the tools a search for tools found.
     */
    private const string MATCHES = 'matches';

    /**
     * The field that holds the pages of one answer.
     */
    private const string CONTENT = 'content';

    /**
     * The address of a page.
     */
    private const string URL = 'url';

    /**
     * The title of a page.
     */
    private const string TITLE = 'title';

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
     * Whether the hook reports this event; a tool that failed is a finished one.
     */
    public function isEvent(HookType $hookType): bool
    {
        if ($hookType->is(HookType::ToolFinished) && $this->isToolFailure()) {
            return true;
        }

        return $this->line->isTextAt($hookType->value, self::EVENT);
    }

    /**
     * The event the journal answers: a session start that resumes the same session is a resume, as the session keeps
     * everything it was given at its start, and a tool that failed is a finished one. A payload that names no event is
     * refused.
     */
    public function callEvent(): string
    {
        if ($this->isToolFailure()) {
            return HookType::ToolFinished->value;
        }

        if ($this->isResume()) {
            return HookType::SessionResumed->value;
        }

        return $this->line->text(self::EVENT)->getOrThrow(HookPayloadInvalid::withoutEvent());
    }

    /**
     * Whether the hook reports a tool that failed, such as a command that ended with another code than 0.
     */
    public function isToolFailure(): bool
    {
        return $this->line->isTextAt(self::TOOL_FAILURE_EVENT, self::EVENT);
    }

    /**
     * Whether the hook reports a tool that failed, or one whose response says it did.
     */
    public function isFailedTool(): bool
    {
        return $this->isToolFailure() || $this->line->isTrue(self::TOOL_RESPONSE, self::IS_ERROR);
    }

    /**
     * The tool failures the driver reported without a finish hook.
     *
     * @return list<ToolFailure>
     */
    public function toolFailures(): array
    {
        $failures = [];

        foreach ($this->line->entries('journal_tool_failures') as $entry) {
            $tool = $entry->text(__('core.drivers.hook_payload.tool_failures.text.toolname'));
            $call = $entry->text(__('core.drivers.hook_payload.tool_failures.text.callid'));
            $output = $entry->words('output');

            if ($tool->isEmpty() || $call->isEmpty() || $output->isEmpty()) {
                continue;
            }

            $failures[] = new ToolFailure($tool->get(), $call->get(), $output->get());
        }

        return $failures;
    }

    /**
     * Whether the hook reports a tool that finished and did what it was asked.
     */
    public function isToolSuccess(): bool
    {
        return $this->isEvent(HookType::ToolFinished)
            && ! $this->isToolFailure()
            && $this->line->isTrue(self::TOOL_RESPONSE, self::SUCCESS);
    }

    /**
     * Whether the driver starts an earlier session again.
     */
    private function isResume(): bool
    {
        $isResumed = $this->line->isTextAt(self::RESUME_SOURCE, self::SESSION_SOURCE);

        return $this->isEvent(HookType::SessionStarted) && $isResumed;
    }

    /**
     * The identity of the native child the hook is about; none when it is about none.
     *
     * @return Option<string>
     */
    public function agentId(): Option
    {
        return $this->line->text(self::AGENT_ID);
    }

    /**
     * The type of native child the hook is about; none when the driver does not say, or names no job with it.
     *
     * @return Option<string>
     */
    public function agentType(): Option
    {
        return $this->line->text(self::AGENT_TYPE)
            ->filterNot(in_array(?, self::GENERAL_AGENT_TYPES, true));
    }

    /**
     * The identity of the native child the tool answered it started; none when it started none.
     *
     * @return Option<string>
     */
    public function dispatchedAgentId(): Option
    {
        return $this->line->text(self::TOOL_RESPONSE, self::DISPATCHED_AGENT_ID);
    }

    /**
     * The work the tool gives a native child; none when the input holds none.
     *
     * @return Option<string>
     */
    public function handedWork(): Option
    {
        return $this->toolInputText(self::PROMPT);
    }

    /**
     * The driver's own session; none when the driver does not say.
     *
     * @return Option<string>
     */
    public function sessionId(): Option
    {
        return $this->line->text(self::SESSION_ID);
    }

    /**
     * The folder the agent is in; none when the driver does not say.
     *
     * @return Option<string>
     */
    public function currentFolder(): Option
    {
        return $this->line->text(self::CURRENT_FOLDER);
    }

    /**
     * The tool the hook is about; none when it is about none.
     *
     * @return Option<string>
     */
    public function toolName(): Option
    {
        return $this->line->text(self::TOOL_NAME);
    }

    /**
     * The command the shell tool was given; none when it was given none.
     *
     * @return Option<string>
     */
    public function shellCommand(): Option
    {
        return $this->line->text(self::TOOL_INPUT, self::COMMAND);
    }

    /**
     * The text the tool was given under the key; none when the input holds no text there.
     *
     * @param  string  $key
     * @return Option<string>
     */
    public function toolInputText(string $key): Option
    {
        return $this->line->text(self::TOOL_INPUT, $key);
    }

    /**
     * The texts under the key in each entry of a list the tool was given; none when the input holds no such list.
     *
     * @param  string  $list
     * @param  string  $key
     * @return list<string>
     */
    public function toolInputTexts(string $list, string $key): array
    {
        $texts = [];

        foreach ($this->line->entries(self::TOOL_INPUT, $list) as $entry) {
            array_push($texts, ...$entry->text($key));
        }

        return $texts;
    }

    /**
     * Everything the tool was given, as JSON text.
     */
    public function toolInputJson(): string
    {
        return $this->line->jsonText(self::TOOL_INPUT);
    }

    /**
     * Everything the tool answered, as JSON text; for a tool that failed what it says of that.
     */
    public function responseJson(): string
    {
        if ($this->isToolFailure()) {
            return $this->line->jsonText(self::ERROR);
        }

        return $this->line->jsonText(self::TOOL_RESPONSE);
    }

    /**
     * The id the driver gave the tool call; none when it gave none, or a blank one.
     *
     * @return Option<string>
     */
    public function toolCallId(): Option
    {
        return $this->line->text(self::TOOL_USE_ID);
    }

    /**
     * The tool's response when it is one text; none when it is not.
     *
     * @return Option<string>
     */
    public function responseText(): Option
    {
        return $this->line->text(self::TOOL_RESPONSE);
    }

    /**
     * What the tool's response says it printed on standard output; none when it printed nothing there.
     *
     * @return Option<string>
     */
    public function responseStdout(): Option
    {
        if ($this->isToolFailure()) {
            return $this->line->text(self::ERROR);
        }

        return $this->line->text(self::TOOL_RESPONSE, self::STDOUT);
    }

    /**
     * What the tool's response says it printed on standard error; none when it printed nothing there.
     *
     * @return Option<string>
     */
    public function responseStderr(): Option
    {
        return $this->line->text(self::TOOL_RESPONSE, self::STDERR);
    }

    /**
     * The names of the tools the tool's response says a search for tools found.
     *
     * @return list<string>
     */
    public function foundTools(): array
    {
        return $this->line->texts(self::TOOL_RESPONSE, self::MATCHES);
    }

    /**
     * The pages on the web the tool's response lists, each address once; an address that is no web page is left out.
     *
     * @return list<WebPage>
     */
    public function responseWebPages(): array
    {
        $pages = [];

        foreach ($this->line->entries(self::TOOL_RESPONSE, self::RESULTS) as $result) {
            foreach ($result->entries(self::CONTENT) as $page) {
                $url = $page->text(self::URL)->filter(Str::isUrl(?, ['http', 'https']));

                foreach ($url as $address) {
                    $pages[$address] = new WebPage($page->text(self::TITLE)->getOrElse($address), $address);
                }
            }
        }

        return array_values($pages);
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

        $texts = [...$this->responseText(), ...$this->responseStdout(), ...$this->responseStderr()];

        $printed = implode("\n", $texts);

        return Option::fromValue(trim($printed));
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
