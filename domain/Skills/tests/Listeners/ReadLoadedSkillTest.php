<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Listeners;

use App\Drivers\Claude\HookProtocol;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Skills\Events\SkillRead;
use Domain\Skills\Listeners\ReadLoadedSkill;
use Domain\Skills\Tests\Support\SeedsSkills;
use Illuminate\Support\Facades\Event;
use Override;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(ReadLoadedSkill::class)]
final class ReadLoadedSkillTest extends EngineTestCase
{
    use SeedsSkills;
    use SeedsToolCalls;

    private Actor $agent;

    private string $chatId;

    /**
     * The skills that were read, each with its reader.
     *
     * @var list<list<string>>
     */
    private array $reads = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->agent = $this->actor();
        $this->chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$this->agent])->id;

        Event::listen(SkillRead::class, function (SkillRead $read): void {
            $this->reads[] = [$read->skillId, $read->readerId];
        });
    }

    public function test_a_journal_skill_claude_loads_itself_counts_as_read(): void
    {
        $skill = $this->skill();

        $this->receive('Skill', ['skill' => 'releases']);

        $this->assertSame([[$skill->id, $this->agent->actorId()]], $this->reads);
    }

    public function test_a_skill_a_subagent_loads_counts_not_for_its_parent(): void
    {
        $this->skill();
        $this->receive('Skill', ['skill' => 'releases'], ['agent_id' => 'child']);

        $this->assertSame([], $this->reads);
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
