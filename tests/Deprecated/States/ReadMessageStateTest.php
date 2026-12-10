<?php

declare(strict_types=1);

namespace Tests\Deprecated\States;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Agents\Dtos\AgentText;
use App\Messages\Commands\ReadMessage\ReadMessageCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Deprecated\States\ReadMessageState;
use App\Deprecated\States\StartPayloads\InboxReading;
use App\Deprecated\States\StateBuilder;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\Support\Seeding\SessionHook;
use Tests\Deprecated\Support\Seeding\StateHandle;
use Tests\Deprecated\Support\Skills\NewestSessionViewsScope;
use Tests\Deprecated\TestCase;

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
        $id = $this->journal->actAs('Owner')->run(new SendMessageCommand($inbox->id, 'Plan the release.'))->get()->id;
        $this->journal->stateOn('Planner', $reading, fn (StateHandle $state) => $state);

        $this->journal->actAs('Planner')->run(new ReadMessageCommand($inbox->id, $id));
        $this->journal->assertNoFrame('Planner', $reading);
    }

    public function test_a_skill_loaded_while_reading_is_recorded_once_and_ends_the_walk(): void
    {
        $this->useTemporaryFolderFor(RootFolder::SessionSkills);
        $this->journal->owner()->agent('Planner')->refreshSkills()->sharedInbox('Owner', 'Planner');
        $session = $this->journal->sessionCalled('Planner');
        $this->journal->handSkillsTo($session);
        $inbox = $this->journal->sharedInboxOf('Owner', 'Planner');
        $reading = $this->app->make(StateBuilder::class)->make(new InboxReading($inbox->id, $session->agent_id));
        $this->journal->actAs('Owner')->run(new SendMessageCommand($inbox->id, 'Load the journal skill.'));

        $this->journal->stateOn('Planner', $reading, fn (StateHandle $state) => $state
            ->steps([SessionHook::skillLoaded('journal')], fn (StateAssert $stack) => $stack->isLive()));

        $sessionReads = new NewestSessionViewsScope($session->id, 5);
        $reads = array_values($session->skillReadEntries()->tap($sessionReads)->get()->all());
        $this->assertSame(['journal'], array_column($reads, 'skill_key'));
    }

    public function test_the_stop_instruction_counts_more_than_one_page_of_unread_messages(): void
    {
        $this->journal->owner()->agent('Planner')->sharedInbox('Owner', 'Planner');
        $inbox = $this->journal->sharedInboxOf('Owner', 'Planner');
        $reader = $this->journal->agentCalled('Planner');
        $reading = $this->app->make(StateBuilder::class)->make(new InboxReading($inbox->id, $reader->id));

        for ($number = 1; $number <= 21; $number++) {
            $this->journal->postMessage('Owner', $inbox, "Message {$number}");
        }

        $this->journal->pushState('Planner', $reading);

        $text = AgentText::of('core.messages.read_now', ['count' => 21]);
        $words = $this->app->make(AgentTextRenderer::class)->render($text);
        $this->journal->stateOn('Planner', $reading, fn (StateHandle $state) => $state->stop(
            fn (StateAssert $reply) => $reply->refuses($words),
        ));
    }

    public function test_a_message_sent_past_a_full_unread_page_still_counts(): void
    {
        $this->journal->owner()->agent('Planner')->sharedInbox('Owner', 'Planner');
        $inbox = $this->journal->sharedInboxOf('Owner', 'Planner');
        $reader = $this->journal->agentCalled('Planner');
        $reading = $this->app->make(StateBuilder::class)->make(new InboxReading($inbox->id, $reader->id));

        for ($number = 1; $number <= 20; $number++) {
            $this->journal->postMessage('Owner', $inbox, "Message {$number}");
        }

        $this->journal->pushState('Planner', $reading);
        $this->journal->actAs('Owner')->run(new SendMessageCommand($inbox->id, 'Message 21'));

        $text = AgentText::of('core.messages.read_now', ['count' => 21]);
        $words = $this->app->make(AgentTextRenderer::class)->render($text);
        $this->journal->stateOn('Planner', $reading, fn (StateHandle $state) => $state->stop(
            fn (StateAssert $reply) => $reply->refuses($words),
        ));
    }

    public function test_a_message_that_arrives_while_the_agent_works_is_offered_once_with_its_number(): void
    {
        $this->journal->owner()->agent('Planner')->sharedInbox('Owner', 'Planner');
        $inbox = $this->journal->sharedInboxOf('Owner', 'Planner');
        $reader = $this->journal->agentCalled('Planner');
        $reading = $this->app->make(StateBuilder::class)->make(new InboxReading($inbox->id, $reader->id));
        $id = $this->journal->actAs('Owner')->run(new SendMessageCommand($inbox->id, 'Check the plot.'))->get()->id;
        $message = $inbox->getMessage($id);
        $notice = AgentText::of('core.messages.unread_notice', [
            'number' => $message->number,
            'inbox' => strtoupper($inbox->id),
            'message' => $id,
        ]);

        $this->journal->stateOn('Planner', $reading, fn (StateHandle $state) => $state
            ->toolFinished('ls', fn (StateAssert $reply) => $reply->notifies($notice))
            ->toolFinished('ls', fn (StateAssert $reply) => $reply->omitsNotice($notice)));

        $this->assertSame(1, $inbox->refresh()->unreadMessageCountOf($reader));
    }
}
