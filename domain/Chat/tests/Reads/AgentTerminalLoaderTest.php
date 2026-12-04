<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Reads;

use Domain\Chat\Data\AgentInput;
use Domain\Chat\Data\AgentTerminalData;
use Domain\Chat\Data\TerminalCommandData;
use Domain\Chat\Http\Loaders\AgentTerminalLoader;
use Domain\Chat\Tests\TestCase;
use Tests\Support\Entries\Attributes\TestsRead;
use Tests\Support\RefreshHookDatabase;

/**
 * An agent's terminal lists the commands it ran, oldest first, each with its line and whether it still runs.
 */
#[TestsRead(AgentTerminalLoader::class)]
final class AgentTerminalLoaderTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_commands_are_listed_oldest_first_with_their_lines(): void
    {
        $journal = $this->journal->owner()->agent('Builder')->actAs('Builder');
        $journal->createProcessRun('First', 'cat composer.json');
        $journal->createProcessRun('Second', 'ls -la');
        $this->journal->actAs('Owner');

        $commands = $this->read('Builder')->commands;

        $this->assertSame(['cat composer.json', 'ls -la'], array_map(fn (TerminalCommandData $command) => $command->line, $commands));
    }

    private function read(string $agent): AgentTerminalData
    {
        $agentId = $this->journal->agentCalled($agent)->id;

        return $this->app->make(AgentTerminalLoader::class)(AgentInput::validateAndCreate(['agentId' => $agentId]));
    }
}
