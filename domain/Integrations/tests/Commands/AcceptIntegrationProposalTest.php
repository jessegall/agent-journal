<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use App\Engine\Records\Exceptions\RecordMissing;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Integrations\Commands\AcceptIntegrationProposal\AcceptIntegrationProposalCommand;
use Domain\Integrations\Commands\RefuseIntegrationProposal\RefuseIntegrationProposalCommand;
use Domain\Integrations\Data\ActionChoiceData;
use Domain\Integrations\Data\DescribedServiceData;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Enums\IntegrationProposalStatus;
use Domain\Integrations\Exceptions\IntegrationProposalRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Tests\Support\SeedsProposals;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ChatDomain::class)]
#[TestSubject(AcceptIntegrationProposalCommand::class)]
final class AcceptIntegrationProposalTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsProposals;

    public function test_it_makes_the_integration_and_writes_so_to_the_agent(): void
    {
        $proposal = $this->proposal();

        $this->dispatch(new AcceptIntegrationProposalCommand($proposal->id, $this->reviewed($proposal)));

        $account = IntegrationAccount::query()->sole();
        $messages = $this->domain(InboxesApi::class)->findMessages(MessageFilters::inInbox($this->chatId)->last(5));

        $this->assertSame($this->user->actorId(), $account->owner_actor_id);
        $this->assertUsedOnlyIn($this->chatId, $account);
        $this->assertSame(IntegrationProposalStatus::Approved, $proposal->fresh()->status);
        $this->assertTrue($proposal->fresh()->getService()->is($this->serviceOf($account)));

        // No checked file of the journal speaks for a service its owner described, whatever its key looks like.
        $account->provider = IntegrationManifestData::GITHUB;

        $this->assertTrue($account->approvedService()->isEmpty());

        $this->assertSame(
            [__('integrations.proposal_message.approved', ['name' => 'Weather'])],
            $messages->pluck('body')->values()->all(),
        );
    }

    public function test_an_agent_cannot_approve(): void
    {
        $proposal = $this->proposal();
        $service = $this->reviewed($proposal);

        $this->assertThrows(
            fn () => $this->asActor(
                $this->agentActor(),
                fn () => $this->dispatch(new AcceptIntegrationProposalCommand($proposal->id, $service)),
            ),
            RecordMissing::class,
        );

        $this->assertSame(0, IntegrationAccount::query()->count());
    }

    public function test_a_refused_proposal_makes_nothing(): void
    {
        $proposal = $this->proposal();

        $this->dispatch(new RefuseIntegrationProposalCommand($proposal->id));

        $this->assertThrows(
            fn () => $this->dispatch(new AcceptIntegrationProposalCommand($proposal->id, $this->reviewed($proposal))),
            IntegrationProposalRefused::class,
        );

        $this->assertSame(0, IntegrationAccount::query()->count());
    }

    /**
     * The proposed service as the user approves it, signed in and for this chat alone.
     */
    private function reviewed(IntegrationProposal $proposal): DescribedServiceData
    {
        $draft = ServiceDraftData::ofProposal($proposal);

        return $draft->withSignIn($draft->reading->signIns[0]->key, $this->weatherSignIn())
            ->toService('Weather', ActionChoiceData::from(['isAll' => true]), new Some($this->chatId));
    }
}
