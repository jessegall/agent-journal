<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Listeners;

use App\Drivers\Claude\HookProtocol;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Skills\Listeners\MarkLoadedSkill;
use Domain\Skills\Marks\LoadedSkillMark;
use Override;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(MarkLoadedSkill::class)]
final class MarkLoadedSkillTest extends EngineTestCase
{
    use SeedsToolCalls;

    /**
     * The name of the skill the agent loads.
     */
    private const string SKILL = 'plain-english';

    private Actor $agent;

    private string $chatId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->agent = $this->actor();
        $this->chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$this->agent])->id;
    }

    public function test_a_skill_claude_loads_itself_stands_in_the_chat_as_its_only_line(): void
    {
        $this->receive('Skill', ['skill' => self::SKILL]);

        $mark = ChatMark::query()->inInbox($this->chatId)->sole();

        $this->assertSame(LoadedSkillMark::KEY, $mark->mark_key->get());
        $this->assertSame(self::SKILL, $mark->preview->get());
        $this->assertTrue($mark->is_inline);
    }

    public function test_a_skill_of_a_subagent_stays_out_of_the_chat(): void
    {
        $this->receive('Skill', ['skill' => self::SKILL], ['agent_id' => 'child']);

        $this->assertDatabaseMissing('chat_marks', ['inbox_id' => $this->chatId]);
    }

    public function test_any_other_tool_writes_no_skill(): void
    {
        $this->receive('Read', ['file_path' => '/projects/current/notes.md']);

        $this->assertDatabaseMissing('chat_marks', ['mark_key' => LoadedSkillMark::KEY]);
    }

    /**
     * Records a tool request as Claude sends it, for a run in the chat.
     *
     * @param  string  $toolName
     * @param  array<string, string>  $input
     * @param  array<string, string>  $values  what else Claude sends with it
     */
    private function receive(string $toolName, array $input, array $values = []): void
    {
        $runId = $this->startChatRun($this->agent, $this->chatId);

        $call = $this->app->make(HookProtocol::class)->callOf([
            'hook_event_name' => 'PreToolUse',
            'tool_name' => $toolName,
            'tool_input' => $input,
            ...$values,
        ]);

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));
    }
}
