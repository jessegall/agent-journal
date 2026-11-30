<?php

declare(strict_types=1);

namespace Tests\Machinery\Hooks\Drivers;

use App\Agents\Drivers\ClaudeCode\ClaudeCodeAdapter;
use App\Agents\Drivers\Codex\CodexAdapter;
use App\Agents\Drivers\Contracts\DriverCall;
use App\Agents\Drivers\Hooks\DriverReply;
use App\Agents\Drivers\Hooks\HookPayload;
use App\Agents\Drivers\Hooks\JudgedCall;
use App\Models\Agents\AgentRuntime;
use App\Processes\Contracts\ShellCommandParser as ShellCommandParserContract;
use App\Processes\ShellCommandParser;
use App\States\AgentStack;
use App\States\HookAnswer;
use App\Support\Decisions\Decision;
use App\Support\Inputs\Contracts\HookInput;
use App\Support\Inputs\FileEditRequested;
use App\Support\Inputs\ShellCommandRequested;
use App\Values\AgentText;
use App\Values\StackTarget;
use Closure;
use PHPUnit\Framework\Attributes\Group;
use Tests\Fixtures\Hooks\InMemoryFrameFactory;
use Tests\Support\CommittedHookStack;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Recordings\TestScenario;
use Tests\Support\TestText;
use Tests\TestCase;

/**
 * The hook keeps each runtime's delivered skills its own: another runtime's settings folder is neither read nor
 * written, the agent's own delivered SKILL.md is never written, and a refusal names no path or runtime.
 */
#[TestsMachinery(ClaudeCodeAdapter::class)]
#[TestsMachinery(CodexAdapter::class)]
#[Group('end-to-end')]
final class DeliveredSkillsGuardTest extends TestCase
{
    use CommittedHookStack;

    private const string STATE_FOLDER = '/Users/someone/.journal-runner';

    private const string OTHER_RUNTIME = '01jd8x0g9m3qz6v4k2t7r5w1zz';

    public function test_a_read_of_another_runtimes_skills_is_refused_without_naming_its_path(): void
    {
        $path = self::STATE_FOLDER.'/runtimes/'.self::OTHER_RUNTIME.'/journal-skills/skills/journal/SKILL.md';

        $reply = $this->claudeCode('Read', ['file_path' => $path]);

        $this->assertRefusedWith(TestText::words(AgentText::of('core.drivers.other_runtime')), $reply);
        $this->assertStringNotContainsString(self::OTHER_RUNTIME, $reply->stdout);
        $this->assertStringNotContainsString(self::STATE_FOLDER, $reply->stdout);
    }

    public function test_a_search_inside_another_runtimes_folder_is_refused(): void
    {
        $reply = $this->claudeCode('Grep', ['pattern' => 'journal', 'path' => $this->otherRuntimeFolder()]);

        $this->assertRefusedWith(TestText::words(AgentText::of('core.drivers.other_runtime')), $reply);
    }

    public function test_an_edit_of_the_agents_own_delivered_skill_is_refused_without_naming_its_path(): void
    {
        $path = $this->ownRuntimeFolder().'/journal-skills/skills/journal/SKILL.md';

        $reply = $this->claudeCode('Edit', ['file_path' => $path, 'old_string' => 'a', 'new_string' => 'b']);

        $this->assertRefusedWith(TestText::words(AgentText::of('core.drivers.delivered_skill')), $reply);
        $this->assertStringNotContainsString($this->ownRuntimeId(), $reply->stdout);
        $this->assertStringNotContainsString(self::STATE_FOLDER, $reply->stdout);
    }

    public function test_a_codex_patch_of_its_own_delivered_skill_is_refused(): void
    {
        $patch = "*** Begin Patch\n*** Update File: {$this->ownRuntimeFolder()}/skills/journal/SKILL.md\n@@\n-a\n+b\n"
            .'*** End Patch';

        $call = $this->app->make(CodexAdapter::class)->callFor(
            $this->payload('codex', 'apply_patch', ['command' => $patch]),
            $this->hookIdentity(),
        );

        $this->assertRefusedWith(
            TestText::words(AgentText::of('core.drivers.delivered_skill')),
            $call->replyWith(fn () => $this->fail('A refused patch went to the journal.')),
        );
    }

    public function test_the_agent_reads_its_own_skills_and_edits_other_files_as_before(): void
    {
        $ownSkill = $this->ownRuntimeFolder().'/journal-skills/skills/a/SKILL.md';
        $read = $this->claudeCode('Read', ['file_path' => $ownSkill]);
        $edit = $this->app->make(ClaudeCodeAdapter::class)->callFor(
            $this->payload('claude-code', 'Edit', [
                'file_path' => '/work/project/SKILL.md', 'old_string' => 'a', 'new_string' => 'b',
            ]),
            $this->hookIdentity(),
        );

        $this->assertSame(
            '{"hookSpecificOutput":{"hookEventName":"PreToolUse","permissionDecision":"allow"}}',
            $read->stdout,
        );
        $this->assertInstanceOf(JudgedCall::class, $edit);
        $this->assertInstanceOf(FileEditRequested::class, $edit->input);
    }

    public function test_a_codex_shell_read_of_another_runtimes_skills_is_refused_without_naming_its_path(): void
    {
        $this->useTheRealShellParser();

        $reply = $this->codexShell('cat '.$this->otherRuntimeFolder().'/skills/journal/SKILL.md')
            ->replyWith(fn () => $this->fail('A refused shell read went to the journal.'));

        $this->assertRefusedWith(TestText::words(AgentText::of('core.drivers.other_runtime')), $reply);
        $this->assertStringNotContainsString(self::OTHER_RUNTIME, $reply->stdout);
    }

    public function test_a_codex_shell_read_of_its_own_skills_goes_on_to_the_journal(): void
    {
        $this->useTheRealShellParser();

        $call = $this->codexShell('cat '.$this->ownRuntimeFolder().'/skills/journal/SKILL.md');

        $this->assertInstanceOf(JudgedCall::class, $call);
        $this->assertInstanceOf(ShellCommandRequested::class, $call->input);
    }

    public function test_a_shell_line_the_parser_cannot_read_is_judged_word_by_word(): void
    {
        $call = $this->codexShell('cat "$(echo '.$this->otherRuntimeFolder().'/skills/journal/SKILL.md)"');

        $this->assertRefusedWith(
            TestText::words(AgentText::of('core.drivers.other_runtime')),
            $call->replyWith(fn () => $this->fail('A refused shell read went to the journal.')),
        );
    }

    public function test_a_claude_code_shell_read_of_another_runtimes_folder_is_refused(): void
    {
        $this->useTheRealShellParser();

        $reply = $this->claudeCode('Bash', ['command' => 'ls '.$this->otherRuntimeFolder()]);

        $this->assertRefusedWith(TestText::words(AgentText::of('core.drivers.other_runtime')), $reply);
    }

    private function codexShell(string $line): DriverCall
    {
        return $this->app->make(CodexAdapter::class)->callFor(
            $this->payload('codex', 'Bash', ['command' => $line]),
            $this->hookIdentity(),
        );
    }

    /**
     * The Processes parser instead of the listed test parser, so a plain line parses into its parts.
     */
    private function useTheRealShellParser(): void
    {
        $this->app->scoped(ShellCommandParserContract::class, ShellCommandParser::class);
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function claudeCode(string $tool, array $arguments): DriverReply
    {
        $allowed = new HookAnswer(
            Decision::allow(),
            [],
            [],
            new AgentStack([], new InMemoryFrameFactory(), new StackTarget('agent-1', 'session-1')),
        );

        return $this->app->make(ClaudeCodeAdapter::class)
            ->callFor($this->payload('claude-code', $tool, $arguments), $this->hookIdentity())
            ->replyWith(fn (HookInput $input, Closure $render) => $render($allowed, TestText::renderer()));
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function payload(string $driver, string $tool, array $arguments): HookPayload
    {
        $recording = new TestScenario($this->journal, "{$driver}/terminal-turn");

        return HookPayload::from([
            ...$recording->hookFields('PreToolUse', 2),
            'cwd' => '/work/project',
            'tool_name' => $tool,
            'tool_input' => $arguments,
        ]);
    }

    private function assertRefusedWith(string $reason, DriverReply $reply): void
    {
        $this->assertSame(
            ['hookEventName' => 'PreToolUse', 'permissionDecision' => 'deny', 'permissionDecisionReason' => $reason],
            json_decode($reply->stdout, true)['hookSpecificOutput'],
        );
    }

    private function ownRuntimeId(): string
    {
        return AgentRuntime::findForSession($this->target->sessionId)->id;
    }

    private function ownRuntimeFolder(): string
    {
        return self::STATE_FOLDER.'/runtimes/'.$this->ownRuntimeId();
    }

    private function otherRuntimeFolder(): string
    {
        return self::STATE_FOLDER.'/runtimes/'.self::OTHER_RUNTIME;
    }
}
