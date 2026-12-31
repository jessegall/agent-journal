<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\States;

use App\Drivers\Claude;
use App\Drivers\Codex;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Models\ActorFrame;
use Domain\Core\Agents\Tests\Support\ReadsOverview;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\ReadSkills\ReadSkillsCommand;
use Domain\Skills\Commands\WriteShippedSkill\WriteShippedSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\ShippedSkillData;
use Domain\Skills\Guards\SkillGuardReader;
use Domain\Skills\Models\Skill;
use Domain\Skills\Overview\SkillOverviewSection;
use Domain\Skills\States\SkillsRootState;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(SkillsRootState::class)]
final class SkillsRootStateTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use ReadsOverview;
    use SeedsAccounts;

    public function test_a_starting_session_names_each_required_skill_and_forgets_what_was_read(): void
    {
        $user = $this->actor();
        $agent = $this->agent();

        $skill = $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(
                    name: 'Messages',
                    description: 'Read before answering messages.',
                    body: '# Messages',
                    isRequired: true,
                ),
            ),
        );

        $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(name: 'Tasks', description: 'Read before declaring a task.', body: '# Tasks'),
            ),
        );

        $this->asActor($agent, fn () => $this->dispatch(new ReadSkillsCommand([$skill->id])));

        $named = __('skills.overview.required_skill', [
            'number' => $skill->number,
            'skill' => 'Messages',
            'id' => $skill->id,
        ]);

        $this->assertSame([$named], $this->app->make(SkillOverviewSection::class)->linesFor($agent));
    }

    public function test_the_start_of_a_session_and_the_overview_read_no_text_of_a_skill(): void
    {
        $this->actor();

        $agent = $this->agent();
        $data = CreateSkillData::new(name: 'Tasks', description: 'Read first.', body: '# Tasks', isRequired: true);

        $this->dispatch(new CreateSkillCommand($data));

        $start = $this->queriesOn('skills', fn () => $this->beginSession($agent));
        $section = $this->app->make(SkillOverviewSection::class);
        $overview = $this->queriesOn('skills', static fn (): array => $section->linesFor($agent));

        // The start reads the required skills once, and which tools need which skill for the card.
        $this->assertCount(1, preg_grep('/"is_required"/', $start));
        $this->assertCount(1, $overview);
        $this->assertSame([], preg_grep('/select \*|"body"/', [...$start, ...$overview]));
    }

    public function test_a_required_skill_read_in_one_session_holds_again_in_the_next_and_can_be_read_again(): void
    {
        $this->actor();

        $agent = $this->agent();

        $skill = $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(
                    name: 'Messages',
                    description: 'Read before answering messages.',
                    body: '# Messages',
                    isRequired: true,
                ),
            ),
        );

        $this->beginSession($agent);

        $this->asActor($agent, fn () => $this->dispatch(new ReadSkillsCommand([$skill->id])));

        $readInFirst = $this->usesUntilHeld($agent);

        $this->beginSession($agent);

        $heldInSecond = $this->usesUntilHeld($agent);

        $this->asActor($agent, fn () => $this->dispatch(new ReadSkillsCommand([$skill->id])));

        $readInSecond = $this->usesUntilHeld($agent);

        $this->assertTrue($readInFirst->isEmpty());
        $this->assertSame(6, $heldInSecond->get());
        $this->assertTrue($readInSecond->isEmpty());
    }

    public function test_a_skill_that_was_read_is_asked_for_again_after_a_compaction_and_not_after_a_restart(): void
    {
        $this->actor();

        $agent = $this->agent();

        $skill = $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(
                    name: 'Messages',
                    description: 'Read before answering messages.',
                    body: '# Messages',
                    isRequired: true,
                ),
            ),
        );

        $this->beginSession($agent);
        $this->asActor($agent, fn () => $this->dispatch(new ReadSkillsCommand([$skill->id])));

        $this->beginSession($agent, HookType::SessionResumed, 'resume');

        $afterRestart = $this->usesUntilHeld($agent);

        $this->beginSession($agent, HookType::SessionStarted, 'compact');

        $afterCompaction = $this->usesUntilHeld($agent);

        $this->assertTrue($afterRestart->isEmpty());
        $this->assertTrue($afterCompaction->isDefined());
    }

    #[WritesRecords('a stack saved before the split of its root state')]
    public function test_a_stack_saved_before_the_split_holds_the_tools_for_an_unread_skill_as_before(): void
    {
        $agent = $this->agent();

        ActorFrame::query()->forActor($agent->actorId())->forTypes(['skills.root'])->update(['data' => json_encode([
            'requiredSkillIds' => ['01JSKILLAAAAAAAAAAAAAAAAAA'],
            'readSkillIds' => [],
            'toolUses' => 5,
        ])]);

        $migration = require base_path('domain/Skills/database/migrations/2026_12_24_120000_split_skills_frames.php');

        $migration->up();

        $this->assertSame(HookDecision::Deny, $this->tool($agent, ToolType::Write));
    }

    public function test_a_written_file_of_a_kind_waits_for_each_skill_that_asks_for_it_in_one_instruction(): void
    {
        $this->actor();

        $agent = $this->agent();

        $vue = $this->guarding('views', [[
            'key' => 'file.before',
            'endings' => ['VUE'],
        ]]);

        $sql = $this->guarding('queries', [[
            'key' => 'file.before',
            'endings' => ['.sql', 'vue'],
        ]]);

        $this->beginSession($agent);

        $claude = $this->claudeWrites($agent, '/work/app/Page.Vue');

        $this->assertSame(HookDecision::Deny, $claude->decision);
        $this->assertSame(1, substr_count($claude->reason->get(), 'skills_read'));
        $this->assertStringContainsString($vue, $claude->reason->get());
        $this->assertStringContainsString($sql, $claude->reason->get());
        $this->assertStringContainsString('before you write a .vue file', $claude->reason->get());
        $this->assertSame(HookDecision::Deny, $this->codexPatches($agent, 'db/Seed.SQL')->decision);
        $this->assertNotSame(HookDecision::Deny, $this->claudeReads($agent, '/work/app/Page.vue')->decision);
        $this->assertNotSame(HookDecision::Deny, $this->claudeWrites($agent, '/work/app/a.go')->decision);

        $this->asActor($agent, fn () => $this->dispatch(new ReadSkillsCommand([$vue, $sql])));

        $this->assertNotSame(HookDecision::Deny, $this->claudeWrites($agent, '/work/app/Page.vue')->decision);
        $this->assertNotSame(HookDecision::Deny, $this->codexPatches($agent, 'db/seed.sql')->decision);

        $this->beginSession($agent, HookType::SessionStarted, 'compact');

        $this->assertSame(HookDecision::Deny, $this->codexPatches($agent, 'a.vue')->decision);
    }

    public function test_a_command_rule_keeps_its_key_and_a_shown_refusal_asks_for_the_skill(): void
    {
        $this->actor();

        $agent = $this->agent();

        $rows = [[
            'key' => 'command.before',
            'program' => 'git',
            'arguments' => ['push'],
        ]];

        $skill = $this->guarding('releases', $rows);

        $this->beginSession($agent);

        [$guard] = $this->app->make(SkillGuardReader::class)->guardsFor('a', [], []);

        $command = $guard->rules[0]->refusedCommands[0];

        $this->assertSame('git', $command->program);
        $this->assertSame("reading/{$skill}", $command->key->get());
        $this->assertSame([$skill], $command->shared->get()->items);

        $call = new HookCall('PreToolUse', [], ToolType::Shell, toolName: new Some('Bash'));
        $told = $call->withGivenResponse([], [], HookDecision::Deny, ["reading/{$skill}"]);

        $this->dispatch(new ListenHookCommand($agent->actorId(), $told));

        $frame = ActorFrame::query()->forActor($agent->actorId())->forTypes(['skills.read'])->sole();

        $this->assertSame([$skill], $frame->data['unreadIds']);
    }

    public function test_a_tool_that_reads_or_answers_is_never_held_back(): void
    {
        $this->actor();

        $this->guarding('talking', [
            [
                'key' => 'tool.before',
                'tool' => 'skills_read',
            ],
            [
                'key' => 'tool.before',
                'tool' => 'messages_create',
            ],
            [
                'key' => 'tool.before',
                'tool' => 'documents_read',
            ],
        ]);

        $this->assertSame([], $this->app->make(SkillGuardReader::class)->guardsFor('a', [], []));
    }

    /**
     * The id of a shipped skill that is read on the conditions of the rows.
     *
     * @param  string  $key
     * @param  list<array<string, mixed>>  $rows
     * @return string
     */
    private function guarding(string $key, array $rows): string
    {
        $data = CreateSkillData::new(name: $key, description: 'Read first.', body: '# Text');

        $this->dispatch(new WriteShippedSkillCommand(ShippedSkillData::new($key, $data, $rows)));

        return Skill::query()->shippedAs($key)->sole()->id;
    }

    /**
     * The answer to Claude writing the file.
     */
    private function claudeWrites(Actor $agent, string $file): HookResponse
    {
        return $this->claude($agent, 'Write', [
            'file_path' => $file,
            'content' => 'a',
        ]);
    }

    /**
     * The answer to Claude reading the file.
     */
    private function claudeReads(Actor $agent, string $file): HookResponse
    {
        return $this->claude($agent, 'Read', ['file_path' => $file]);
    }

    /**
     * The answer to a tool of Claude.
     *
     * @param  Actor  $agent
     * @param  string  $tool
     * @param  array<string, string>  $input
     * @return HookResponse
     */
    private function claude(Actor $agent, string $tool, array $input): HookResponse
    {
        $call = new Claude\HookProtocol()->callOf([
            'hook_event_name' => 'PreToolUse',
            'tool_name' => $tool,
            'tool_input' => $input,
        ]);

        return $this->dispatch(new ListenHookCommand($agent->actorId(), $call));
    }

    /**
     * The answer to Codex patching the file.
     */
    private function codexPatches(Actor $agent, string $file): HookResponse
    {
        $call = new Codex\HookProtocol()->callOf([
            'hook_event_name' => 'PreToolUse',
            'tool_name' => 'apply_patch',
            'tool_input' => ['command' => "*** Begin Patch\n*** Add File: {$file}\n+a\n*** End Patch"],
        ]);

        return $this->dispatch(new ListenHookCommand($agent->actorId(), $call));
    }

    /**
     * Starts a new session of the agent and gives the journal's answer.
     */
    private function beginSession(
        Actor $agent,
        HookType $hookType = HookType::SessionStarted,
        string $source = 'startup',
    ): HookResponse {
        $call = new HookCall(
            $hookType->value,
            ['source' => $source],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $response = $this->dispatch(new ListenHookCommand($agent->actorId(), $call));

        $this->readOverviewAs($agent);

        return $response;
    }

    /**
     * The use of a writing tool at which the agent is held, counting from one; none when seven uses pass.
     *
     * @param  Actor  $agent
     * @return Option<int>
     */
    private function usesUntilHeld(Actor $agent): Option
    {
        foreach (range(1, 7) as $use) {
            $isHeld = $this->tool($agent, ToolType::Write)->is(HookDecision::Deny);

            if ($isHeld) {
                return new Some($use);
            }
        }

        return None::create();
    }

    /**
     * An agent actor, made beside the signed-in user.
     */
    private function agent(): Actor
    {
        $this->actor();

        return $this->agentActor();
    }

    /**
     * The decision on the agent's request to use a tool of the type.
     */
    private function tool(Actor $agent, ToolType $type): HookDecision
    {
        $call = new HookCall(
            'PreToolUse',
            [],
            $type,
            toolName: new Some('Tool'),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($agent->actorId(), $call))->decision;
    }
}
