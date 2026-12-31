<?php

declare(strict_types=1);

namespace App\Engine\Setups\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\Setups\Commands\RecordSetupProgress\RecordSetupProgressCommand;
use App\Engine\Setups\Data\RecordSetupProgressData;
use App\Engine\Setups\Dto\Setup;
use App\Engine\Setups\Enums\SetupRunChange;
use App\Engine\Setups\Models\SetupRun;
use App\Engine\Setups\SetupRegistry;

/**
 * Completes the setup after the first account once its user starts a chat in their terminal, also when the setup's page
 * is closed.
 */
final readonly class CompleteWelcomeSetupInTerminal
{
    public function __construct(
        private CurrentActor $current,
        private SetupRegistry $setups,
        private CommandBus $commands,
    ) {}

    /**
     * Completes the acting user's open run of the setup when the run that started is one in a terminal.
     */
    public function handle(DriverRunStarted $started): void
    {
        if ($started->type->isNot(DriverRunType::Terminal)) {
            return;
        }

        foreach ($this->current->acting() as $actor) {
            foreach ($this->openSetupOf($actor) as $setup) {
                $data = RecordSetupProgressData::new(SetupRunChange::Complete, $setup->stageCount());

                $this->commands->dispatch(new RecordSetupProgressCommand($setup->key, $data));
            }
        }
    }

    /**
     * The setup after the first account while the actor's run of it is open.
     *
     * @param  Actor  $actor
     * @return Option<Setup>
     */
    private function openSetupOf(Actor $actor): Option
    {
        $isOpen = SetupRun::query()
            ->forActorAndSetup($actor->actorId(), SetupRegistry::WELCOME)
            ->option()
            ->filter(static fn (SetupRun $run): bool => $run->status->isOpen())
            ->isDefined();

        return $this->setups->find(SetupRegistry::WELCOME)->filter(static fn (): bool => $isOpen);
    }
}
