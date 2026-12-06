<?php

declare(strict_types=1);

namespace Tests\Support\Agents;

use App\Agents\Models\AgentSession;
use App\Agents\Models\AgentStartChoice;
use App\Drivers\DriverKey;
use Carbon\CarbonImmutable;
use Closure;
use Tests\Support\Seeding\TestJournal;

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
        AgentStartChoice::create($this->journal->agentCalled($this->name)->id, $driverKey, $model, null, $effort);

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
