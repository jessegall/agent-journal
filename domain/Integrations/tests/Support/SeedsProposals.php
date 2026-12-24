<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Commands\AcceptIntegrationProposal\AcceptIntegrationProposalCommand;
use Domain\Integrations\Data\ActionChoiceData;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Enums\IntegrationReach;
use Domain\Integrations\Mcp\Tools\CreateIntegrationProposalTool;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationProposal;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\EngineTestCase;

/**
 * A user in a chat with an agent that proposes the weather service.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait SeedsProposals
{
    use SeedsServices;

    protected Actor $user;

    protected Actor $agent;

    protected string $chatId;

    /**
     * Seals nothing for real, and starts the chat in which the agent proposes.
     */
    protected function startProposing(): void
    {
        $this->fakeSecrets();

        $this->user = $this->actor();
        $this->agent = $this->newActor();

        $this->chatId = $this->domain(InboxesApi::class)
            ->create(label: 'Weather', members: [$this->user, $this->agent])
            ->id;
    }

    /**
     * What the agent is told when it proposes the weather service, with the given arguments in place of the usual ones;
     * one that is null is left out.
     *
     * @param  array<string, mixed>  $arguments
     * @return TestResponse
     */
    protected function propose(array $arguments = []): TestResponse
    {
        return $this->asActor($this->agent, function () use ($arguments): TestResponse {
            $this->workInRun($this->agent, $this->chatId);

            return JournalServer::tool(CreateIntegrationProposalTool::class, array_filter([
                'openapi' => $this->weatherSpecification(),
                'reason' => 'Look up the weather',
                ...$arguments,
            ], static fn (mixed $argument): bool => $argument !== null));
        });
    }

    /**
     * The weather service as the agent proposed it.
     */
    protected function proposal(): IntegrationProposal
    {
        $this->startProposing();

        $this->propose()->assertHasNoErrors();

        return IntegrationProposal::query()->sole();
    }

    /**
     * The proposed weather service, approved for the reach.
     */
    protected function approvedIntegration(IntegrationReach $reach): IntegrationAccount
    {
        $proposal = $this->proposal();
        $draft = ServiceDraftData::ofProposal($proposal);

        $service = $draft->withSignIn($draft->reading->signIns[0]->key, $this->weatherSignIn())
            ->toService('Weather', ActionChoiceData::from(['isAll' => true]), $reach->inboxOf($this->chatId));

        $this->dispatch(new AcceptIntegrationProposalCommand($proposal->id, $service));

        return IntegrationAccount::query()->sole();
    }
}
