<?php

declare(strict_types=1);

namespace Domain\Delegation\Tests\Support;

use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Delegation\Mcp\Tools\DispatchAgentTool;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Illuminate\Support\Facades\Queue;
use Laravel\Mcp\Server\Testing\TestResponse;

/**
 * Calls the dispatch tool from a host agent's run.
 */
trait DispatchesAgents
{
    use SeedsNativeHosts;
    use SeedsProfiles;

    private const string WORK = "Review the checkout changes.\n\nRead `src/` and say what breaks.";

    /**
     * Keeps dispatch tests from starting real messages and checkout work.
     */
    protected function setUpDispatchesAgents(): void
    {
        Queue::fake([ReplyToMessage::class, PrepareProjectCheckout::class]);
    }

    /**
     * The id of a profile on the host's driver whose agents only read.
     */
    private function readerProfile(): string
    {
        $values = [
            'driver' => 'codex',
            'model' => 'gpt-6-luna',
            'effort' => 'low',
            'access' => ['tools' => ['read']],
        ];

        return $this->profile($values)->id;
    }

    /**
     * Calls agents_dispatch as the host, from inside its run.
     *
     * @param  AgentResource  $host
     * @param  string  $runId
     * @param  array<string, string>  $arguments
     * @return TestResponse
     */
    private function dispatchAs(AgentResource $host, string $runId, array $arguments): TestResponse
    {
        return $this->asActor($host, function () use ($runId, $arguments): TestResponse {
            $this->app->make(CurrentRun::class)->enter(DriverRun::query()->findOrFail($runId)->asResource());

            return JournalServer::tool(DispatchAgentTool::class, $arguments);
        });
    }
}
