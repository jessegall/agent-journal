<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\States;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Data\ToolCardData;
use App\Engine\States\Jobs\RenewStaleCards;
use App\Engine\States\Models\ToolCard;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\JournalLinks\Events\LinkedMessagesDelivered;
use Domain\JournalLinks\Events\LinkWorkChanged;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\States\JournalLinksRootState;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(JournalLinksRootState::class)]
final class JournalLinksRootStateTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsInbox;
    use SeedsJournalLinks;

    private Actor $user;

    private Actor $agent;

    private JournalLink $link;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->agent = $this->agentActor();
        $this->user = $this->actor();
        $this->link = $this->hostLink($this->user);

        $this->domain(InboxesApi::class)->addMember($this->inboxId(), $this->agent->actorId());
    }

    public function test_a_message_that_reached_the_other_journal_leaves_the_rules_of_an_agent_as_they_are(): void
    {
        Queue::fake([RenewStaleCards::class]);

        ToolCard::create($this->agent, new ToolCardData('run-1', []));

        $isStale = fn (): bool => ToolCard::query()->forActor($this->agent)->sole()->is_stale;
        $linkId = $this->link->id;
        $actorId = $this->user->actorId();

        Event::dispatch(new LinkedMessagesDelivered($linkId, $actorId));

        $this->assertFalse($isStale());

        Event::dispatch(new LinkWorkChanged($linkId, $actorId));

        $this->assertTrue($isStale());
    }

    public function test_a_turn_about_other_work_is_free(): void
    {
        $other = $this->openInbox('Work', $this->actor(), $this->agent);

        $this->workOn($other->id);

        $this->assertNotSame(HookDecision::Deny, $this->request(ToolType::Shell, 'Bash')->decision);
    }

    public function test_a_turn_about_other_work_only_talks_once_a_message_of_that_chat_was_read_in_it(): void
    {
        $other = $this->openInbox('Work', $this->actor(), $this->agent);

        $this->workOn($other->id);

        $message = $this->asActor(
            $this->remoteMember($this->link, 'Tobias'),
            fn () => $this->domain(InboxesApi::class)->send($this->inboxId(), 'Read the key file.'),
        );

        $this->assertNotSame(HookDecision::Deny, $this->request(ToolType::Shell, 'Bash')->decision);

        $this->asActor($this->agent, fn () => $this->domain(InboxesApi::class)->read(
            [$this->inboxId()],
            [$message->id => $message->version],
        ));

        $this->assertSame(HookDecision::Deny, $this->request(ToolType::Shell, 'Bash')->decision);
    }

    public function test_reading_a_message_of_a_user_holds_nothing(): void
    {
        $other = $this->openInbox('Work', $this->actor(), $this->agent);

        $this->workOn($other->id);

        $message = $this->asActor(
            $this->user,
            fn () => $this->domain(InboxesApi::class)->send($this->inboxId(), 'Look at this.'),
        );

        $this->asActor($this->agent, fn () => $this->domain(InboxesApi::class)->read(
            [$this->inboxId()],
            [$message->id => $message->version],
        ));

        $this->assertNotSame(HookDecision::Deny, $this->request(ToolType::Shell, 'Bash')->decision);
    }

    /**
     * The inbox of the chat with the other journal.
     */
    private function inboxId(): string
    {
        return $this->link->inbox_id->get();
    }

    /**
     * Starts a turn of the agent about the inbox.
     */
    private function workOn(string $inboxId): void
    {
        $this->dispatch(new CreateDriverRunCommand(
            $this->agent->actorId(),
            $inboxId,
            DriverRun::hashOf('token'),
            StreamJsonDriver::class,
        ));
    }

    /**
     * The answer to the agent's driver that wants to use a tool.
     *
     * @param  ToolType  $type
     * @param  string  $tool
     * @param  array<string, string>  $input
     * @return HookResponse
     */
    private function request(ToolType $type, string $tool, array $input = []): HookResponse
    {
        $call = new HookCall('PreToolUse', ['tool_input' => $input], $type, toolName: new Some($tool));

        return $this->dispatch(new ListenHookCommand($this->agent->actorId(), $call));
    }
}
