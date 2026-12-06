<?php

declare(strict_types=1);

namespace Tests\States;

use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Data\AgentText;
use App\Messages\Commands\ReadMessage\ReadMessageCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Resolvers\Skills\Scopes\NewestSessionReadsScope;
use App\Resolvers\Skills\SkillReadEntryResolver;
use App\Skills\SessionSkillService;
use App\States\ReadMessageState;
use App\States\StartPayloads\InboxReading;
use App\States\StateBuilder;
use App\Support\Files\Enums\RootFolder;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsState;
use Tests\Support\Files\UsesTemporaryRootFolders;
use Tests\Support\Seeding\SessionHook;
use Tests\Support\Seeding\StateHandle;
use Tests\TestCase;

#[TestsState(ReadMessageState::class)]
final class ReadMessageStateTest extends TestCase
{
    use CommitsHookRecords;
    use UsesTemporaryRootFolders;

    private const array TABLES = [
        'agent_stacks',
        'messages',
        'message_reads',
        'message_handlings',
        'inbox_members',
        'skill_generations',
        'skill_reads',
    ];

    public function test_reading_waits_for_the_agents_unread_message(): void
    {
        $this->journal->owner()->agent('Planner')->sharedInbox('Owner', 'Planner');
        $inbox = $this->journal->sharedInboxOf('Owner', 'Planner');
        $reader = $this->journal->agentCalled('Planner');
        $reading = $this->app->make(StateBuilder::class)->make(new InboxReading($inbox->id, $reader->id));

        $this->journal->assertNoFrame('Planner', $reading);
        $id = $this->journal->actAs('Owner')->run(new SendMessageCommand($inbox->id, 'Plan the release.'))->get();
        $this->journal->stateOn('Planner', $reading, fn (StateHandle $state) => $state);

        $this->journal->actAs('Planner')->run(new ReadMessageCommand($id));
        $this->journal->assertNoFrame('Planner', $reading);
    }

    public function test_a_skill_loaded_while_reading_is_recorded_once_and_ends_the_walk(): void
    {
        $this->useTemporaryFolderFor(RootFolder::SessionSkills);
        $this->journal->owner()->agent('Planner')->refreshSkills()->sharedInbox('Owner', 'Planner');
        $session = $this->journal->sessionCalled('Planner');
        $this->app->make(SessionSkillService::class)->hand($session);
        $inbox = $this->journal->sharedInboxOf('Owner', 'Planner');
        $reading = $this->app->make(StateBuilder::class)->make(new InboxReading($inbox->id, $session->agent_id));
        $this->journal->actAs('Owner')->run(new SendMessageCommand($inbox->id, 'Load the journal skill.'));

        $this->journal->stateOn('Planner', $reading, fn (StateHandle $state) => $state
            ->steps([SessionHook::skillLoaded('journal')], fn (StateAssert $stack) => $stack->isLive()));

        $sessionReads = new NewestSessionReadsScope($session->id, 5);
        $reads = array_values(SkillReadEntryResolver::withScope($sessionReads)->many()->resolve()->all());
        $this->assertSame(['journal'], array_column($reads, 'skill_key'));
    }

    public function test_the_stop_instruction_counts_more_than_one_page_of_unread_messages(): void
    {
        $this->journal->owner()->agent('Planner')->sharedInbox('Owner', 'Planner');
        $inbox = $this->journal->sharedInboxOf('Owner', 'Planner');
        $reader = $this->journal->agentCalled('Planner');
        $reading = $this->app->make(StateBuilder::class)->make(new InboxReading($inbox->id, $reader->id));

        for ($number = 1; $number <= 21; $number++) {
            $this->journal->actAs('Owner')->run(new SendMessageCommand($inbox->id, "Message {$number}"));
        }

        $text = AgentText::of('core.messages.read_now', ['count' => 21]);
        $words = $this->app->make(AgentTextRenderer::class)->render($text);
        $this->journal->stateOn('Planner', $reading, fn (StateHandle $state) => $state->stop(
            fn (StateAssert $reply) => $reply->refuses($words),
        ));
    }
}
