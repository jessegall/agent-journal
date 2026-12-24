<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationProposal;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\EngineTestCase;

/**
 * A user with the weather service, and an agent in a chat with them that proposes to change it.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait SeedsProposedChanges
{
    use SeedsProposals;

    protected IntegrationAccount $account;

    /**
     * Starts the chat of a user who has the weather service already.
     */
    protected function startChanging(): void
    {
        $this->startProposing();

        $this->account = $this->weatherAccount($this->user);
    }

    /**
     * What the agent is told when it proposes another level for an alert and a new action that reads, with the given
     * arguments in place of the usual ones.
     *
     * @param  array<string, mixed>  $arguments
     * @return TestResponse
     */
    protected function proposeChange(array $arguments = []): TestResponse
    {
        return $this->propose([
            'integration' => $this->account->id,
            'openapi' => $this->changedSpecification(),
            ...$arguments,
        ]);
    }

    /**
     * The change of the weather service as the agent proposed it.
     *
     * @param  array<string, mixed>  $arguments
     * @return IntegrationProposal
     */
    protected function proposedChange(array $arguments = []): IntegrationProposal
    {
        $this->startChanging();

        $this->proposeChange($arguments)->assertHasNoErrors();

        return IntegrationProposal::query()->sole();
    }

    /**
     * The draft with which the user reviews the change, kept for the browser.
     */
    protected function changeDraft(IntegrationProposal $proposal): ServiceDraftData
    {
        $draft = ServiceDraftData::ofProposal($proposal);

        $this->drafts()->keep($draft);

        return $draft;
    }

    /**
     * A spec with an alert that goes up to another level, and an action that reads the warnings. It names no forecast.
     */
    protected function changedSpecification(): string
    {
        $specification = json_decode($this->weatherSpecification(), true, flags: JSON_THROW_ON_ERROR);

        $specification['components']['schemas']['Alert']['properties']['level']['maximum'] = 9;

        $specification['paths'] = [
            '/alerts' => $specification['paths']['/alerts'],
            '/warnings' => ['get' => [
                'operationId' => 'warnings',
                'summary' => 'Read the warnings',
            ]],
        ];

        return json_encode($specification, JSON_THROW_ON_ERROR);
    }
}
