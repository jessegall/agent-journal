<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Mcp\Tools\CallIntegrationActionTool;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationChange;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\EngineTestCase;

/**
 * An agent in a chat with the owner of the weather service, which prepares an alert there.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait SeedsChanges
{
    use SeedsServices;

    protected Actor $owner;

    protected Actor $agent;

    protected IntegrationAccount $account;

    protected string $chatId;

    protected string $profileId;

    /**
     * Seals nothing for real, and starts the chat in which the agent may prepare an alert.
     */
    protected function startChat(): void
    {
        $this->fakeSecrets();

        $this->owner = $this->actor();
        $this->agent = $this->newActor();
        $this->account = $this->weatherAccount($this->owner);

        $this->profileId = $this->offer($this->agent, prepares: [$this->nameOf($this->account, 'createAlert')]);

        $this->chatId = $this->domain(InboxesApi::class)
            ->create(label: 'Weather', members: [$this->owner, $this->agent])
            ->id;
    }

    /**
     * What the agent is told when it prepares an alert for the city.
     */
    protected function prepare(string $city = 'Gent'): TestResponse
    {
        return $this->asActor($this->agent, function () use ($city): TestResponse {
            $this->workInRun($this->agent, $this->chatId);

            return JournalServer::tool(CallIntegrationActionTool::class, [
                'action' => $this->nameOf($this->account, 'createAlert'),
                'arguments' => ['city' => $city],
            ]);
        });
    }

    /**
     * The alert the agent prepared.
     */
    protected function preparedChange(): IntegrationChange
    {
        $this->startChat();

        $this->prepare()->assertHasNoErrors();

        return IntegrationChange::query()->sole();
    }
}
