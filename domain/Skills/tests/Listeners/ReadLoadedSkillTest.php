<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Listeners;

use App\Drivers\Claude\HookProtocol;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Skills\Events\SkillRead;
use Domain\Skills\Listeners\ReadLoadedSkill;
use Domain\Skills\Tests\Support\SeedsSkills;
use Illuminate\Support\Facades\Event;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadLoadedSkill::class)]
final class ReadLoadedSkillTest extends EngineTestCase
{
    use SeedsInbox;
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
        $this->chatId = $this->openInbox('Talk', [$this->agent])->id;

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

    #[WritesRecords('a stop of a run, which asks Docker to end its program')]
    public function test_a_skill_of_a_call_that_was_stopped_does_not_count_as_read(): void
    {
        $this->skill();

        $runId = $this->startChatRun($this->agent, $this->chatId);

        DriverRun::query()->whereKey($runId)->update(['is_stop_requested' => true]);

        $this->record($runId, 'Skill', ['skill' => 'releases']);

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
        $this->record($this->startChatRun($this->agent, $this->chatId), $toolName, $input, $values);
    }

    /**
     * Records the request in this run.
     *
     * @param  string  $runId
     * @param  string  $toolName
     * @param  array<string, string>  $input
     * @param  array<string, string>  $values
     */
    private function record(string $runId, string $toolName, array $input, array $values = []): void
    {
        $call = $this->app->make(HookProtocol::class)->callOf([
            'hook_event_name' => 'PreToolUse',
            'tool_name' => $toolName,
            'tool_input' => $input,
            ...$values,
        ]);

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));
    }
}
