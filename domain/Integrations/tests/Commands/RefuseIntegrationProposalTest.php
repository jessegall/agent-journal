<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\Records\Exceptions\RecordMissing;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\RemoveRecordMarks\RemoveRecordMarksCommand;
use Domain\Core\Agents\Events\RecordReplyUnwritten;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Integrations\Commands\RefuseIntegrationProposal\RefuseIntegrationProposalCommand;
use Domain\Integrations\Enums\IntegrationProposalStatus;
use Domain\Integrations\Events\OutcomeUnwritten;
use Domain\Integrations\Exceptions\IntegrationProposalRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Tests\Support\SeedsProposals;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ChatDomain::class)]
#[TestSubject(RefuseIntegrationProposalCommand::class)]
final class RefuseIntegrationProposalTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsProposals;

    public function test_the_user_denies_a_proposal_once_and_nothing_is_saved(): void
    {
        $proposal = $this->proposal();

        $this->dispatch(new RefuseIntegrationProposalCommand($proposal->id));

        $this->assertSame(IntegrationProposalStatus::Denied, $proposal->fresh()->status);
        $this->assertSame(0, IntegrationAccount::query()->count());

        $messages = $this->domain(InboxesApi::class)->findMessages(MessageFilters::inInbox($this->chatId)->last(5));

        $this->assertSame(
            [__('integrations.proposal_message.denied', ['name' => 'Weather'])],
            $messages->pluck('body')->values()->all(),
        );

        $this->expectExceptionObject(IntegrationProposalRefused::ended());

        $this->dispatch(new RefuseIntegrationProposalCommand($proposal->id));
    }

    public function test_the_agent_reads_of_the_refusal_while_chats_are_switched_off(): void
    {
        $proposal = $this->proposal();

        $this->dispatch(new UpdateDomainSwitchCommand('chat', UpdateDomainSwitchData::new(false)));
        $this->restartDomains();
        $this->recordEvents();

        $this->dispatch(new RefuseIntegrationProposalCommand($proposal->id));

        $this->assertRaised(
            RecordReplyUnwritten::class,
            fn (RecordReplyUnwritten $notice): bool => $notice->actorId === $this->agent->actorId()
                && str_contains($notice->line, 'Weather'),
        );
    }

    public function test_the_agent_is_told_once_when_the_chat_shows_no_card_of_the_proposal(): void
    {
        $proposal = $this->proposal();
        $record = RecordReference::to(IntegrationProposal::class, $proposal->id);

        $this->dispatch(new RemoveRecordMarksCommand($this->chatId, [$record->toText()]));
        $this->recordEvents();

        $this->dispatch(new RefuseIntegrationProposalCommand($proposal->id));

        $this->assertRaisedTimes(RecordReplyUnwritten::class, 1);
        $this->assertCount(0, $this->domain(InboxesApi::class)->findMessages(MessageFilters::inInbox($this->chatId)->last(5)));
    }

    public function test_the_agent_is_not_told_twice_when_the_reply_is_written(): void
    {
        $proposal = $this->proposal();

        $this->recordEvents();
        $this->dispatch(new RefuseIntegrationProposalCommand($proposal->id));

        $this->assertNotRaised(RecordReplyUnwritten::class);
        $this->assertNotRaised(OutcomeUnwritten::class);
    }

    public function test_the_agent_is_told_when_the_user_who_decides_left_the_chat(): void
    {
        $proposal = $this->proposal();

        $this->dispatch(new RemoveInboxMemberCommand($this->chatId, $this->user->actorId()));
        $this->recordEvents();

        $this->dispatch(new RefuseIntegrationProposalCommand($proposal->id));

        $this->assertRaised(
            OutcomeUnwritten::class,
            fn (OutcomeUnwritten $notice): bool => $notice->actorId === $this->agent->actorId()
                && $notice->writerId === $this->user->actorId(),
        );
        $this->assertRaisedTimes(OutcomeUnwritten::class, 1);
        $this->assertCount(0, $this->domain(InboxesApi::class)->findMessages(MessageFilters::inInbox($this->chatId)->last(5)));
    }

    public function test_an_agent_cannot_decide(): void
    {
        $proposal = $this->proposal();

        $this->expectException(RecordMissing::class);

        $this->asActor($this->agentActor(), fn () => $this->dispatch(new RefuseIntegrationProposalCommand($proposal->id)));
    }

    public function test_a_proposal_that_ran_out_cannot_be_refused(): void
    {
        $proposal = $this->proposal();

        $this->travel(8)->days();

        $this->expectExceptionObject(IntegrationProposalRefused::ended());

        $this->dispatch(new RefuseIntegrationProposalCommand($proposal->id));
    }
}
