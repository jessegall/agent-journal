<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests;

use Domain\Core\Agents\AssignmentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(AssignmentFilters::class)]
final class AssignmentFiltersTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAssignments;

    public function test_the_work_of_a_request_is_found_for_the_agent_that_made_it_alone(): void
    {
        [$parent, $child] = $this->assignedFamily();
        $agents = $this->domain(AgentsApi::class);
        $request = hash('sha256', 'request');

        $found = $agents->findAssignments(AssignmentFilters::ofRequest($parent->actorId, $request));

        $this->assertSame([$child->actorId], $found->pluck('childActorId')->all());
        $this->assertSame(hash('sha256', 'Read the routes.'), $found->firstOrFail()->inputDigest);

        $this->assertEmpty($agents->findAssignments(AssignmentFilters::ofRequest($child->actorId, $request)));
        $this->storeUnrelatedAssignments();
        $otherDigest = hash('sha256', 'another');
        $missing = AssignmentFilters::ofRequest($parent->actorId, $otherDigest);

        $read = $this->recordsReadFrom('agent_assignments', function () use ($agents, $missing): void {
            $this->assertEmpty($agents->findAssignments($missing));
        });

        $this->assertSame(0, $read);
    }

    /**
     * Adds 100 assignment receipts for other requests from the same parent.
     */
    #[WritesRecords('more assignment receipts than a test can create through commands')]
    private function storeUnrelatedAssignments(): void
    {
        $template = (array) DB::table('agent_assignments')->sole();
        $rows = [];

        for ($number = 1; $number <= 100; $number++) {
            $rows[] = array_replace($template, [
                'id' => (string) Str::ulid(),
                'child_id' => (string) Str::ulid(),
                'child_actor_id' => (string) Str::ulid(),
                'inbox_id' => (string) Str::ulid(),
                'request_digest' => hash('sha256', (string) $number),
            ]);
        }

        DB::table('agent_assignments')->insert($rows);
    }
}
