<?php

declare(strict_types=1);

namespace App\Drivers\Routines;

use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Bus\Routines\Routine;
use App\Bus\Routines\RoutineType;
use App\Drivers\Routines\Actions\Data\AdoptAgentContainer;
use App\Drivers\Routines\Actions\Data\BindAgentContainer;
use App\Drivers\Routines\Actions\Data\BuildAgentImage;
use App\Drivers\Routines\Actions\Data\CheckMount;
use App\Drivers\Routines\Actions\Data\ConfirmTurnStart;
use App\Drivers\Routines\Actions\Data\CreateContainer;
use App\Drivers\Routines\Actions\Data\InspectAgentContainer;
use App\Drivers\Routines\Actions\Data\ReconcileTurnStart;
use App\Drivers\Routines\Actions\Data\ReserveAgentStart;
use App\Drivers\Routines\Actions\Data\StartClaimedContainer;
use App\Drivers\Routines\Data\ContainerReference;
use App\Drivers\Routines\Data\TurnInput;
use App\Drivers\Routines\Dtos\PreparedAgentContainer;
use Generator;

final class AgentContainerRoutine extends Routine
{
    public const string NAME = 'agent-container';

    public const int VERSION = 1;

    public static function type(): RoutineType
    {
        return new RoutineType(self::NAME, self::VERSION);
    }

    /**
     * @return Generator<int, mixed, mixed, ContainerReference>
     */
    public function run(TurnInput $input): Generator
    {
        $prepared = yield from $this->prepare($input);

        $container = $prepared->container;

        $bound = yield self::execute(BindAgentContainer::from(['turn' => $input, 'container' => $container]));

        if (! $bound) {
            return yield from $this->reconcile($input, $container);
        }

        return yield from $this->confirm($input, $prepared);
    }

    /**
     * @return Generator<int, mixed, mixed, PreparedAgentContainer>
     */
    private function prepare(TurnInput $input): Generator
    {
        try {
            $plan = yield self::execute(ReserveAgentStart::from(['turn' => $input]));
            $found = yield self::execute(InspectAgentContainer::from(['plan' => $plan]));

            if ($found->exists()) {
                $container = yield self::execute(AdoptAgentContainer::from(['plan' => $plan, 'observation' => $found]));
            } else {
                yield self::execute(BuildAgentImage::from(['sessionId' => $input->sessionId]));
                $container = yield self::execute(CreateContainer::from(['start' => $plan->start]));
            }

            yield self::execute(CheckMount::from(['container' => $container]));

            return new PreparedAgentContainer($container, $found->needsStart);
        } catch (RoutineActionFailed $failure) {
            yield self::execute(ReconcileTurnStart::from(['turn' => $input, 'container' => null]));

            throw $failure;
        }
    }

    /**
     * @return Generator<int, mixed, mixed, ContainerReference>
     */
    private function confirm(TurnInput $input, PreparedAgentContainer $prepared): Generator
    {
        $container = $prepared->container;

        if ($this->needsContainerStart($prepared)) {
            $started = yield self::execute(StartClaimedContainer::from(['turn' => $input, 'container' => $container]));

            if (! $started) {
                return yield from $this->reconcile($input, $container);
            }
        }

        $confirmed = yield self::execute(ConfirmTurnStart::from(['turn' => $input, 'container' => $container]));

        if (! $confirmed) {
            return yield from $this->reconcile($input, $container);
        }

        return $container;
    }

    /**
     * @return Generator<int, mixed, mixed, ContainerReference>
     */
    private function reconcile(TurnInput $input, ContainerReference $container): Generator
    {
        $resolved = yield self::execute(ReconcileTurnStart::from(['turn' => $input, 'container' => $container]));

        if ($resolved === null) {
            throw RoutineActionFailed::withCode('turn_start_refused');
        }

        return $resolved;
    }

    private function needsContainerStart(\App\Drivers\Routines\Dtos\PreparedAgentContainer $prepared): bool
    {
        return (bool) ($prepared->needsStart);
    }
}
