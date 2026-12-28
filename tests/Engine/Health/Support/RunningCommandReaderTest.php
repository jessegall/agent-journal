<?php

declare(strict_types=1);

namespace Tests\Engine\Health\Support;

use App\Engine\Actors\ActorNameReader;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Support\RunningCommandReader;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\ProcessQueue;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;

#[TestSubject(RunningCommandReader::class)]
final class RunningCommandReaderTest extends AgentContainerTestCase
{
    use CountsDatabaseQueries;

    public function test_it_reads_actor_names_once_for_the_running_commands(): void
    {
        $actorId = $this->workingAgent();
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 3));

        $commandNames = ['first command', 'second command', 'third command'];

        foreach ($commandNames as $commandName) {
            $data = CreateBackgroundProcessData::new($commandName, $commandName);
            $this->dispatch(new CreateBackgroundProcessCommand($data));
        }

        $reader = $this->app->make(RunningCommandReader::class);

        /**
         * @var list<HealthCauseData> $causes
         */
        $causes = [];
        $actorQueries = [];

        $processQueries = $this->queriesOn(
            'processes',
            function () use ($reader, &$causes, &$actorQueries): void {
                $actorQueries = $this->queriesOn(
                    'actors',
                    function () use ($reader, &$causes): void {
                        $causes = $reader->causes();
                    },
                );
            },
        );

        $this->assertCount(1, $processQueries);
        $this->assertCount(1, $actorQueries);
        $readCommandNames = array_column($causes, 'name');
        $this->assertSame($commandNames, $readCommandNames);

        $agentName = $this->app->make(ActorNameReader::class)->nameOf($actorId);
        $agentNames = array_fill(0, 3, $agentName);
        $readAgentNames = array_map(self::agentNameFrom(...), $causes);
        $this->assertSame($agentNames, $readAgentNames);
    }

    /**
     * The agent fact of a running command.
     */
    private static function agentNameFrom(HealthCauseData $cause): string
    {
        return $cause->facts[0]->value;
    }
}
