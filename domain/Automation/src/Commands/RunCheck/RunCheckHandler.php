<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\RunCheck;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Jobs\PerformCheck;
use Domain\Automation\Models\Automation;
use Domain\Automation\Policies\AutomationPolicy;
use Domain\Automation\Support\AutomationAccess;
use Generator;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Schedules an authorized manual check after its reservation is saved.
 */
#[Handles(RunCheckCommand::class)]
final readonly class RunCheckHandler extends CommandHandler
{
    public function __construct(private AutomationAccess $access, private AutomationPolicy $policy) {}

    /**
     * @param  RunCheckCommand  $command
     * @param  Automation  $automation
     * @param  Actor  $actor
     * @return Generator<int, PerformCheck, mixed, void>
     */
    public function handle(RunCheckCommand $command, Automation $automation, Actor $actor): Generator
    {
        $automation->assertVersion($command->version);
        $this->access->assertMayRun($actor, $automation);

        if (! $this->policy->update($actor, $automation) || ! $this->access->mayRunCheck($actor, $automation)) {
            throw new AuthorizationException();
        }

        foreach ($automation->startCheck(manual: true) as $attempt) {
            yield new PerformCheck($automation->id, $attempt, $automation->edited_version, manual: true);
        }
    }
}
