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
use App\Http\Actions\ReaderActionAddress;
use App\Mcp\Attributes\SafeWithOutsiders;
use App\Mcp\Contracts\ToolIndex;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\JournalLinks\Commands\ChangeLinkWork\ChangeLinkWorkCommand;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Policies\JournalLinkPolicy;
use Domain\JournalLinks\States\JournalLinksRootState;
use Domain\JournalLinks\States\OutsiderTurnState;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\StateTest;
use Tests\Support\EngineTestCase;

#[StateTest(OutsiderTurnState::class)]
#[StateTest(JournalLinksRootState::class)]
final class OnlyTalkTest extends EngineTestCase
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

    #[TestWith([ToolType::Read, 'Read'])]
    #[TestWith([ToolType::Shell, 'Bash'])]
    #[TestWith([ToolType::Write, 'Edit'])]
    #[TestWith([ToolType::Subagent, 'Task'])]
    #[TestWith([ToolType::Journal, 'mcp__journal__documents_read'])]
    #[TestWith([ToolType::Journal, 'mcp__journal__journal_invites_create'])]
    public function test_a_turn_in_a_chat_with_another_journal_only_talks(ToolType $type, string $tool): void
    {
        $this->workOn($this->inboxId());

        $response = $this->request($type, $tool);

        $this->assertSame(HookDecision::Deny, $response->decision);
        $this->assertStringContainsString($this->inboxId(), $response->reason->get());
    }

    public function test_answering_in_that_chat_goes_on_but_not_in_another(): void
    {
        $this->workOn($this->inboxId());

        $response = $this->request(ToolType::Journal, 'mcp__journal__messages_create', ['to' => $this->inboxId()]);
        $elsewhere = $this->request(ToolType::Journal, 'mcp__journal__messages_create', ['to' => 'agent:3']);
        $overview = $this->request(ToolType::Journal, 'mcp__journal__overview_read');

        $this->assertNotSame(HookDecision::Deny, $response->decision);
        $this->assertSame(HookDecision::Deny, $elsewhere->decision);
        $this->assertNotSame(HookDecision::Deny, $overview->decision);
    }

    public function test_only_these_tools_are_safe_while_an_agent_only_talks(): void
    {
        $tools = $this->app->make(ToolIndex::class)->namesWith(SafeWithOutsiders::class);

        $this->assertSame([
            'memory_weigh',
            'message_reactions_add',
            'messages_create',
            'messages_index',
            'messages_read',
            'overview_read',
            'skills_read',
            'uploads_read',
        ], collect($tools)->sort()->values()->all());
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

        $this->asActor($this->agent, fn () => $this->domain(InboxesApi::class)->read(
            [$this->inboxId()],
            [$message->id => $message->version],
        ));

        $this->assertSame(HookDecision::Deny, $this->request(ToolType::Shell, 'Bash')->decision);

        $prompt = new HookCall('UserPromptSubmit', ['prompt' => 'Go on.'], ToolType::Other);

        $this->dispatch(new ListenHookCommand($this->agent->actorId(), $prompt));

        $this->assertNotSame(HookDecision::Deny, $this->request(ToolType::Shell, 'Bash')->decision);
    }

    public function test_the_user_lets_agents_work_there_and_an_agent_cannot(): void
    {
        $this->workOn($this->inboxId());

        $policy = $this->app->make(JournalLinkPolicy::class);

        $this->assertFalse($policy->update($this->agent, $this->link));
        $this->assertTrue($policy->update($this->user, $this->link));

        $this->from("/chats/{$this->inboxId()}")
            ->post(ReaderActionAddress::of(ChangeLinkWorkCommand::class, $this->link->id, ['isWorkAllowed' => 1]))
            ->assertRedirect("/chats/{$this->inboxId()}");

        $this->assertTrue($this->link->refresh()->is_work_allowed);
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
