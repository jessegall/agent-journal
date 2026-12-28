<?php

declare(strict_types=1);

namespace Domain\Delegation\Tests\Mcp;

use Domain\Core\Agents\Enums\AgentStartType;
use Domain\Delegation\Mcp\Tools\DispatchManyAgentsTool;
use Domain\Delegation\Support\BulkAgentStarter;
use Domain\Delegation\Tests\Support\DispatchesAgents;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DispatchManyAgentsTool::class)]
final class DispatchManyAgentsToolTest extends EngineTestCase
{
    use DispatchesAgents;

    public function test_one_call_starts_an_agent_for_each_job_on_what_the_jobs_share(): void
    {
        [$host] = $this->hostWithCheckout();

        $this->dispatchManyAs($host, $this->mountedRunOf($host, 'claude'), [
            'profile' => $this->readerProfile(),
            'jobs' => [
                ['role' => 'Reader of routes', 'work' => self::WORK],
                ['role' => 'Reader of tests', 'work' => 'Read the tests.', 'effort' => 'high'],
            ],
        ])->assertHasNoErrors()->assertSee(['Reader of routes', 'Reader of tests', '"refused":[]']);

        foreach (['Reader of routes', 'Reader of tests'] as $role) {
            $this->assertDatabaseHas('agents', [
                'role' => $role,
                'parent_id' => $host->id,
                'start_type' => AgentStartType::Journal->value,
            ]);
        }

        $this->assertDatabaseHas('agent_assignments', ['effort' => 'low']);
        $this->assertDatabaseHas('agent_assignments', ['effort' => 'high']);
        $this->assertDatabaseHas('messages', ['body' => 'Read the tests.']);
    }

    public function test_a_refused_job_stops_none_of_the_others_and_is_named_with_its_place(): void
    {
        [$host] = $this->hostWithCheckout();

        $this->dispatchManyAs($host, $this->mountedRunOf($host, 'claude'), [
            'profile' => $this->readerProfile(),
            'jobs' => [
                ['role' => 'Without work'],
                ['role' => 'On no profile', 'work' => self::WORK, 'profile' => '01JZZZZZZZZZZZZZZZZZZZZZZZ'],
                ['role' => 'Reader', 'work' => self::WORK],
            ],
        ])->assertHasNoErrors()->assertSee(['"place":1', '"place":2', 'Without work', 'On no profile']);

        $this->assertDatabaseCount('agent_assignments', 1);
        $this->assertDatabaseHas('agents', ['role' => 'Reader', 'parent_id' => $host->id]);
    }

    public function test_a_repeated_call_gives_back_the_first_agents(): void
    {
        [$host] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');

        $arguments = [
            'profile' => $this->readerProfile(),
            'jobs' => [
                ['role' => 'One', 'work' => self::WORK, 'requestKey' => 'one'],
                ['role' => 'Two', 'work' => self::WORK, 'requestKey' => 'two'],
            ],
        ];

        $this->dispatchManyAs($host, $runId, $arguments)->assertHasNoErrors();
        $this->dispatchManyAs($host, $runId, $arguments)->assertHasNoErrors();

        $this->assertDatabaseCount('agent_assignments', 2);
    }

    public function test_no_job_and_more_jobs_than_one_call_starts_are_refused_whole(): void
    {
        [$host] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');
        $job = ['role' => 'Reader', 'work' => self::WORK];

        foreach ([[], array_fill(0, BulkAgentStarter::JOBS_LIMIT + 1, $job)] as $jobs) {
            $this->dispatchManyAs($host, $runId, ['profile' => $this->readerProfile(), 'jobs' => $jobs])->assertHasErrors();
        }

        $this->assertDatabaseCount('agent_assignments', 0);
    }
}
