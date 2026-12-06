<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Agents\AgentStopService;
use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Bus\ConsoleOwner;
use App\Bus\Contracts\CommandBus;
use App\Bus\Exceptions\ConsoleOwnerMissing;
use App\Resolvers\Agents\AgentStackRecordResolver;
use App\Sessions\States\ProfileState;
use App\States\StateTypeRegistryCache;
use Illuminate\Console\Command;

/**
 * Ends every live session whose stack does not rest on the profile state, stopping its container first, so the next
 * start of each agent opens a stack on the current bottom. Messages, questions, outputs and drafts stay in their own
 * rows, where the states that need them find them again.
 */
final class RebuildSessionStacksCommand extends Command
{
    protected $signature = 'sessions:rebuild-stacks';

    protected $description = 'End every live session whose stack does not rest on the profile state';

    /**
     * @throws ConsoleOwnerMissing
     */
    public function handle(ConsoleOwner $owner, CommandBus $commands, AgentStopService $stops): int
    {
        return $owner->within(fn (): int => $this->rebuildStacks($commands, $stops));
    }

    private function rebuildStacks(CommandBus $commands, AgentStopService $stops): int
    {
        $targets = AgentStackRecordResolver::targetsWithBottomOtherThan(StateTypeRegistryCache::keyOf(ProfileState::class))->resolve();

        foreach ($targets as $target) {
            $commands->run(new StopAgentCommand($target->agentId));
            $stops->finish($target->sessionId);
        }

        $count = count($targets);
        $summary = sprintf('Ended %d sessions; each agent starts on the profile state next time.', $count);
        $this->line($summary);

        return self::SUCCESS;
    }
}
