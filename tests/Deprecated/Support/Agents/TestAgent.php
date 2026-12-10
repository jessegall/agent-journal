<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Agents;

use App\Agents\Dtos\RecordedToolCall;
use App\Agents\Models\AgentSession;
use App\Agents\Models\AgentToolCall;
use App\Drivers\DriverKey;
use Carbon\CarbonImmutable;
use Closure;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\Agents\TestSession;

/**
 * An agent of the test, acted on in its own scope: it keeps its start choice, retires and reaches its newest session.
 */
final class TestAgent
{
    public function __construct(private readonly TestJournal $journal, private readonly string $name) {}

    /**
     * The agent keeps the driver, model and effort for its next start.
     */
    public function keepStartChoice(string $driver, string $model, string $effort): self
    {
        $driverKey = DriverKey::fromString($driver);
        $this->journal->agentCalled($this->name)->createAgentStartChoice($driverKey, $model, null, $effort);

        return $this;
    }

    /**
     * The agent retires now.
     */
    public function retire(): self
    {
        $this->journal->agentCalled($this->name)->retireAt(CarbonImmutable::now());

        return $this;
    }

    /**
     * The agent's tool call log holds so many calls, named tool_0 onwards, the newest last.
     */
    public function logToolCalls(int $count): self
    {
        $agent = $this->journal->agentCalled($this->name);

        foreach (range(0, $count - 1) as $number) {
            $call = new RecordedToolCall("tool_{$number}", '{}', '{}', AgentToolCall::OUTCOME_SUCCEEDED, 1);
            $agent->createAgentToolCall($call);
        }

        return $this;
    }

    /**
     * The agent's newest session, handed to the scope.
     *
     * @param  Closure(TestSession): mixed  $scope
     */
    public function session(Closure $scope): self
    {
        $scope(new TestSession($this->journal, $this->newestSession()));

        return $this;
    }

    private function newestSession(): AgentSession
    {
        return AgentSession::query()
            ->withoutGlobalScopes()
            ->where('agent_id', $this->journal->agentCalled($this->name)->id)
            ->latest('id')
            ->firstOrFail();
    }
}
