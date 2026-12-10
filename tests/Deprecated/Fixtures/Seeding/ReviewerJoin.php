<?php

declare(strict_types=1);

namespace Tests\Fixtures\Seeding;

use App\Agents\Models\Agent;
use Tests\Deprecated\Support\Seeding\ScenarioRequirement;
use Tests\Deprecated\Support\Seeding\StartScenario;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * A test scenario: an agent of the given name joins the journal's owner and acts.
 *
 * @implements StartScenario<Agent>
 */
final readonly class ReviewerJoin implements StartScenario
{
    public function __construct(private string $name = 'Reviewer') {}

    public function requirements(): ScenarioRequirement
    {
        return new ScenarioRequirement(names: ['Owner']);
    }

    public function freshNames(): array
    {
        return [$this->name];
    }

    public function start(TestJournal $journal): Agent
    {
        return $journal->agent($this->name)->actAs($this->name)->agentCalled($this->name);
    }
}
