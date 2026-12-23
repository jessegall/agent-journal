<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Mcp\Tools\UpdateProfileTool;
use Domain\Profiles\Models\AddressRequest;
use Domain\Profiles\Models\Profile;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\EngineTestCase;

/**
 * An agent in a chat with the owner of the journal, on a profile that reaches the web alone, which requests SSH on one
 * server.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait SeedsAddressRequests
{
    use SeedsProfiles;

    /**
     * SSH on one server.
     */
    private const array SERVER = ['address' => '203.0.113.7', 'port' => 22];

    /**
     * Why the agent needs it.
     */
    private const string REASON = 'Read the logs of the server.';

    protected Actor $owner;

    protected Actor $agent;

    protected string $profileId;

    protected string $chatId;

    /**
     * Starts the chat in which the agent works, with what its profile allows.
     *
     * @param  array<string, mixed>  $access
     */
    protected function startOnProfile(array $access = []): void
    {
        $this->owner = $this->actor();
        $this->agent = $this->agentActor();
        $this->profileId = $this->profile(['access' => $access])->id;

        $this->dispatch(new AddProfileAgentCommand($this->profileId, $this->agent->actorId()));

        $this->chatId = $this->chatWith($this->agent);
    }

    /**
     * A chat of the owner with the agent.
     */
    protected function chatWith(Actor $agent): string
    {
        return $this->domain(InboxesApi::class)
            ->create(label: 'Server', members: [$this->owner, $agent])
            ->id;
    }

    /**
     * What the agent gets when it changes what the profile allows from the chat it works in.
     *
     * @param  array<string, mixed>  $access
     * @param  string  $reason
     * @return TestResponse
     */
    protected function sendAccess(array $access, string $reason = self::REASON): TestResponse
    {
        return $this->sendAccessAs($this->agent, $this->chatId, $access, $reason);
    }

    /**
     * What an agent gets when it does so from its own chat.
     *
     * @param  Actor  $agent
     * @param  string  $chatId
     * @param  array<string, mixed>  $access
     * @param  string  $reason
     * @return TestResponse
     */
    protected function sendAccessAs(
        Actor $agent,
        string $chatId,
        array $access,
        string $reason = self::REASON,
    ): TestResponse {
        return $this->asActor($agent, function () use ($agent, $chatId, $access, $reason): TestResponse {
            $this->workInRun($agent, $chatId);

            return JournalServer::tool(UpdateProfileTool::class, array_filter([
                'profile' => $this->profileId,
                'access' => $access,
                'reason' => $reason,
            ]));
        });
    }

    /**
     * The request of the agent for the server.
     */
    protected function requestedServer(): AddressRequest
    {
        $this->startOnProfile();

        $this->sendAccess(['addresses' => [self::SERVER]])->assertHasNoErrors();

        return AddressRequest::query()->sole();
    }

    /**
     * The addresses the profile may reach now.
     *
     * @return list<string>
     */
    protected function openAddresses(): array
    {
        return Profile::query()->findOrFail($this->profileId)->access->addressLabels();
    }
}
