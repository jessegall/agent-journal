<?php

declare(strict_types=1);

namespace Tests\Engine\Health\Support;

use App\Engine\Actors\ActorNameReader;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Support\ContainerLoad;
use App\Engine\Health\Support\ContainerLoadReader;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;

#[TestSubject(ContainerLoadReader::class)]
final class ContainerLoadReaderTest extends AgentContainerTestCase
{
    use CountsDatabaseQueries;

    public function test_it_reads_running_command_facts_once_for_all_agent_containers(): void
    {
        $actorId = $this->workingAgent();
        $data = CreateBackgroundProcessData::new('npm run build', 'npm run build');
        $this->dispatch(new CreateBackgroundProcessCommand($data));

        $loads = [
            new ContainerLoad('first', 'container-one', true, 0, 400 * 1024 ** 2),
            new ContainerLoad('second', 'container-two', true, 0, 300 * 1024 ** 2),
            new ContainerLoad('third', 'container-three', true, 0, 200 * 1024 ** 2),
        ];
        $reader = $this->app->make(ContainerLoadReader::class);

        /**
         * @var list<HealthCauseData> $reading
         */
        $reading = [];
        $actorQueries = [];

        $processQueries = $this->queriesOn(
            'processes',
            function () use ($reader, $loads, &$reading, &$actorQueries): void {
                $actorQueries = $this->queriesOn(
                    'actors',
                    function () use ($reader, $loads, &$reading): void {
                        $reading = $reader->heaviestInMemory($loads);
                    },
                );
            },
        );

        $this->assertCount(1, $processQueries);
        $this->assertCount(1, $actorQueries);
        $this->assertCount(3, $reading);

        $agentName = $this->app->make(ActorNameReader::class)->nameOf($actorId);
        $agentNames = array_fill(0, 3, $agentName);
        $readAgentNames = array_map(self::agentNameFrom(...), $reading);
        $this->assertSame($agentNames, $readAgentNames);

        $readCommandNames = array_map(self::commandNameFrom(...), $reading);
        $this->assertSame(
            ['npm run build', 'npm run build', 'npm run build'],
            $readCommandNames,
        );
    }

    /**
     * The agent fact of a container cause.
     */
    private static function agentNameFrom(HealthCauseData $cause): string
    {
        return $cause->facts[2]->value;
    }

    /**
     * The command fact of a container cause.
     */
    private static function commandNameFrom(HealthCauseData $cause): string
    {
        return $cause->facts[1]->value;
    }
}
