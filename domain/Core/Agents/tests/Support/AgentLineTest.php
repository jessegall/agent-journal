<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Engine\Actors\StartedAgentReader;
use App\Engine\Options\Some;
use App\Engine\Records\RecordOwnerAccess;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Support\AgentLine;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CopiesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentLine::class)]
final class AgentLineTest extends EngineTestCase
{
    use CopiesRecords;
    use CountsDatabaseQueries;
    use SeedsAssignments;

    public function test_the_agents_below_are_asked_of_the_database_also_when_there_are_hundreds(): void
    {
        [$parent, $child] = $this->assignedFamily();
        $this->copyRecord('agents', $child->id, 2, ['actor_id']);

        $ofThree = $this->questionsOf(fn () => $this->assertSame(3, $this->countBelow($parent)));

        $this->copyRecord('agents', $child->id, 597, ['actor_id']);

        $ofHundreds = $this->questionsOf(fn () => $this->assertSame(600, $this->countBelow($parent)));

        // The same words with the same number of places: no id of an agent below passed through the journal.
        $this->assertSame($ofThree, $ofHundreds);
    }

    public function test_whether_an_agent_decides_about_a_record_of_one_below_it_reads_the_same_for_hundreds(): void
    {
        [$parent, $child] = $this->assignedFamily();
        $this->copyRecord('agents', $child->id, 2, ['actor_id']);

        $ofThree = $this->questionsOf(fn () => $this->assertTrue($this->decides($parent, $child)));

        $this->copyRecord('agents', $child->id, 597, ['actor_id']);
        $this->app->forgetScopedInstances();

        $ofHundreds = $this->questionsOf(fn () => $this->assertTrue($this->decides($parent, $child)));

        $this->assertSame($ofThree, $ofHundreds);
        $this->assertFalse($this->decides($child, $parent));
    }

    /**
     * How many agents the database finds below the parent.
     */
    private function countBelow(AgentResource $parent): int
    {
        $query = DB::table('agents');

        $this->app->make(StartedAgentReader::class)->keepBelow($query, 'actor_id', $parent->actorId());

        return $query->count();
    }

    /**
     * Whether the agent decides about a record of the other one.
     */
    private function decides(AgentResource $agent, AgentResource $owner): bool
    {
        return $this->app->make(RecordOwnerAccess::class)->decidesAbout($agent, new Some($owner->actorId()));
    }
}
