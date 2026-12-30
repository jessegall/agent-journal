<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\Records\Exceptions\RecordMissing;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\Events\RecordReplyUnwritten;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Integrations\Commands\RefuseIntegrationProposal\RefuseIntegrationProposalCommand;
use Domain\Integrations\Enums\IntegrationProposalStatus;
use Domain\Integrations\Exceptions\IntegrationProposalRefused;
use Domain\Integrations\Models\IntegrationAccount;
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
