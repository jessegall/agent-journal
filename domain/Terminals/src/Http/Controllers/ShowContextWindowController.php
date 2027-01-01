<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Sessions\CompactionWindowReader;
use App\Engine\Settings\Settings;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\ContextSizeReader;
use Domain\Core\Agents\Contracts\WaitingNewsReader;
use Domain\Terminals\Enums\WaiterHeader;
use Domain\Terminals\Http\Requests\ShowContextWindowRequest;
use Illuminate\Http\Response;

/**
 * Tells the launcher of an agent without a window what its next turn runs on: after how many tokens it compacts the
 * context, and the model and the effort chosen for it by now.
 */
final readonly class ShowContextWindowController
{
    public function __construct(
        private ContextSizeReader $sizes,
        private AccountProviderRegistry $providers,
        private CompactionWindowReader $windows,
        private AgentsApi $agents,
        private Settings $settings,
        private WaitingNewsReader $news,
    ) {}

    /**
     * The number of tokens as text, or no content when the driver chooses it, with the choice and whether anything
     * waits in headers.
     */
    public function __invoke(ShowContextWindowRequest $request): Response
    {
        $run = $request->run();
        $provider = $this->providers->ofDriver($run->driver);
        $size = $this->sizes->ofActor($run->actorId)->tokens;
        $window = $this->windows->windowFor($provider, $size);

        $headers = [...$this->choiceOf($run->actorId, $provider), ...$this->waitingOf($run->actorId)];

        if ($window === 0) {
            return new Response(status: Response::HTTP_NO_CONTENT, headers: $headers);
        }

        return new Response((string) $window, headers: [
            'Content-Type' => 'text/plain',
            ...$headers,
        ]);
    }

    /**
     * The header that says whether anything still waits for the agent.
     *
     * @param  string  $actorId
     * @return array<string, string>
     */
    private function waitingOf(string $actorId): array
    {
        return [WaiterHeader::TurnWaiting->value => $this->news->read($actorId) ? 'yes' : 'no'];
    }

    /**
     * The header with the model, the effort and the other models of the agent; none once it was given another driver,
     * which this program cannot start.
     *
     * @param  string  $actorId
     * @param  AccountProvider  $provider
     * @return array<string, string>
     */
    private function choiceOf(string $actorId, AccountProvider $provider): array
    {
        foreach ($this->agents->findFirst(AgentFilters::forActors($actorId)) as $agent) {
            if ($agent->driver::provider() !== $provider::class) {
                continue;
            }

            $others = implode(',', $provider->models()->keysBesides($agent->model, $this->settings));

            return [WaiterHeader::TurnChoice->value => "{$agent->model->key()} {$agent->effort->key()} {$others}"];
        }

        return [];
    }
}
