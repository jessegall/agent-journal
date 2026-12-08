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

        $bound = yield new BindAgentContainer($input, $container);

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
            $plan = yield new ReserveAgentStart($input);
            $found = yield new InspectAgentContainer($plan);

            if ($found->exists()) {
                $container = yield new AdoptAgentContainer($plan, $found);
            } else {
                yield new BuildAgentImage($input->sessionId);
                $container = yield new CreateContainer($plan->start);
            }

            yield new CheckMount($container);

            return new PreparedAgentContainer($container, $found->needsStart);
        } catch (RoutineActionFailed $failure) {
            yield new ReconcileTurnStart($input);

            throw $failure;
        }
    }

    /**
     * @return Generator<int, mixed, mixed, ContainerReference>
     */
    private function confirm(TurnInput $input, PreparedAgentContainer $prepared): Generator
    {
        $container = $prepared->container;

        $needsStart = $prepared->needsStart;

        if ($needsStart) {
            $started = yield new StartClaimedContainer($input, $container);

            if (! $started) {
                return yield from $this->reconcile($input, $container);
            }
        }

        $confirmed = yield new ConfirmTurnStart($input, $container);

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
        $resolved = yield new ReconcileTurnStart($input, $container);

        if ($resolved === null) {
            throw RoutineActionFailed::withCode('turn_start_refused');
        }

        return $resolved;
    }
}
