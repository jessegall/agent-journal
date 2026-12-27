<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Claude;
use App\Drivers\Codex;
use App\Drivers\JsonHookProtocol;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ToolUseReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Keeps how PHP reads hooks of each program and what it replies in one file, for the program in Rust that has to do the
 * same (rust/hooks/tests/hook.rs).
 */
#[TestSubject(JsonHookProtocol::class)]
final class JsonHookProtocolTest extends EngineTestCase
{
    private const string FILE = __DIR__.'/../Fixtures/ToolCards/hooks.json';

    /**
     * The sorts of tools of each program, which Rust reads.
     */
    private const string TOOLS = __DIR__.'/../../resources/hooks/tools.json';

    /**
     * Set to write the file anew, after a change of how a hook is read or answered.
     */
    private const string WRITES = 'WRITE_TOOL_CARD_CASES';

    private const string PROJECT = '/work/app';

    public function test_the_kept_hooks_are_read_and_answered_as_they_are_here(): void
    {
        $cases = [];

        foreach (self::protocols() as $driver => $protocol) {
            foreach ([...self::payloads(), ...self::payloadsOf($driver)] as $name => $payload) {
                $cases[] = $this->caseOf("{$driver}: {$name}", $driver, $protocol, $payload);
            }
        }

        $written = json_encode($cases, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";

        if (getenv(self::WRITES) !== false) {
            file_put_contents(self::FILE, $written);
        }

        $this->assertStringEqualsFile(self::FILE, $written, 'Run this test with '.self::WRITES.'=1 and test Rust again.');
    }

    public function test_rust_knows_the_same_tools_of_each_driver(): void
    {
        $kept = json_decode((string) file_get_contents(self::TOOLS), true, flags: JSON_THROW_ON_ERROR);

        foreach (self::protocols() as $driver => $protocol) {
            $plain = array_map(static fn (ToolType $type): string => $type->value, $protocol::TOOL_TYPES);

            $this->assertSame($plain, $kept[$driver]['types']);
        }
    }

    /**
     * @return array<string, JsonHookProtocol>
     */
    private static function protocols(): array
    {
        return [
            'claude' => new Claude\HookProtocol(),
            'codex' => new Codex\HookProtocol(),
        ];
    }

    /**
     * Hooks both drivers send alike.
     *
     * @return array<string, array<string, mixed>>
     */
    private static function payloads(): array
    {
        return [
            'a shell command' => self::payloadOf('Bash', [
                'command' => 'mvn verify',
                'description' => 'Test it',
            ]),
            'a shell command that is done' => [
                ...self::payloadOf('Bash', ['command' => 'mvn verify'], 'PostToolUse'),
                'tool_response' => [
                    'stdout' => 'BUILD SUCCESS',
                    'stderr' => '',
                ],
            ],
            'a tool of the journal' => self::payloadOf('mcp__journal__tasks_index', ['page' => 1]),
            'a file through the journal' => self::payloadOf('mcp__journal__folder_write', ['path' => 'a.md']),
            'a tool nobody knows' => self::payloadOf('mcp__other__lookup', []),
            'a tool of a subagent' => [
                ...self::payloadOf('Bash', ['command' => 'go vet']),
                'agent_id' => 'agent-7',
            ],
        ];
    }

    /**
     * Hooks only the driver sends.
     *
     * @param  string  $driver
     * @return array<string, array<string, mixed>>
     */
    private static function payloadsOf(string $driver): array
    {
        if ($driver === 'codex') {
            return ['a search on the web' => self::payloadOf('web_search', ['query' => 'maven'])];
        }

        return [
            'an edit by a whole path' => self::payloadOf('Edit', ['file_path' => '/work/app/src/a.go']),
            'an edit from the folder it is in' => self::payloadOf('Edit', ['file_path' => '../docs/./b.md']),
            'an edit outside the project' => self::payloadOf('Write', ['file_path' => '/work/apple/c.md']),
            'a notebook' => self::payloadOf('NotebookEdit', ['notebook_path' => '/work/app/n.ipynb']),
            'a search for tools' => self::payloadOf('ToolSearch', ['query' => 'tasks']),
            'a file that is read' => self::payloadOf('Read', ['file_path' => '/etc/hosts'], 'PostToolUse'),
            'a command in the background' => self::payloadOf('Bash', [
                'command' => 'npm run dev',
                'run_in_background' => true,
            ]),
        ];
    }

    /**
     * @param  string  $tool
     * @param  array<string, mixed>  $input
     * @param  string  $event
     * @return array<string, mixed>
     */
    private static function payloadOf(string $tool, array $input, string $event = 'PreToolUse'): array
    {
        return [
            'session_id' => 'session-1',
            'cwd' => '/work/app/src',
            'hook_event_name' => $event,
            'tool_name' => $tool,
            'tool_input' => $input,
            'tool_use_id' => 'toolu_1',
        ];
    }

    /**
     * The hook, the tool PHP reads in it, and its reply to each response.
     *
     * @param  string  $name
     * @param  string  $driver
     * @param  JsonHookProtocol  $protocol
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function caseOf(string $name, string $driver, JsonHookProtocol $protocol, array $payload): array
    {
        $reported = $protocol->callOf($payload, new Some(self::PROJECT));
        $call = $this->app->make(ToolUseReader::class)->withToolUse($reported);

        return [
            'name' => $name,
            'program' => $driver,
            'project' => self::PROJECT,
            'payload' => $payload,
            'tool' => [
                'name' => Option::plainValueOf($call->toolName),
                'type' => $call->toolType->value,
                'targetFiles' => $call->toolType->is(ToolType::Journal) ? [] : $call->targetFiles,
                'isToolSearch' => $call->isToolSearch,
                'input' => $payload['tool_input'],
            ],
            'command' => Option::plainValueOf($call->shellCall->map(static fn ($shell): string => $shell->command)),
            'replies' => self::repliesTo($protocol, $call),
        ];
    }

    /**
     * What the hook script prints and ends with for each response.
     *
     * @param  JsonHookProtocol  $protocol
     * @param  HookCall  $call
     * @return list<array<string, mixed>>
     */
    private static function repliesTo(JsonHookProtocol $protocol, HookCall $call): array
    {
        $isShell = $call->shellCall->isDefined();
        $shellCommand = $isShell && $call->event === 'PreToolUse' ? new Some('wrapped 7 -- mvn verify') : new None();
        $context = new Some("A message waits.\nHalf full.");
        $replies = [];

        foreach ([
            new HookResponse(HookDecision::Neutral),
            new HookResponse(HookDecision::Neutral, context: $context),
            new HookResponse(HookDecision::Allow, shellCommand: $shellCommand),
            new HookResponse(HookDecision::Allow, shellCommand: $shellCommand, context: $context),
            new HookResponse(HookDecision::Deny, new Some('Start it as a process.'), context: $context),
            new HookResponse(HookDecision::Stop, new Some('Your user stopped you.')),
        ] as $response) {
            $reply = $protocol->replyOf($call, $response);

            $replies[] = [
                'decision' => $response->decision->value,
                'reason' => Option::plainValueOf($response->reason),
                'lines' => $response->context->map(explode("\n", ?))->getOrElse([]),
                'shellLine' => Option::plainValueOf($response->shellCommand),
                'reply' => $reply,
                'shownReply' => $protocol->withShownContext($reply, $call, $response),
            ];
        }

        return $replies;
    }
}
