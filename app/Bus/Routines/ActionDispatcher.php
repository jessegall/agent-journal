<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Bus\Routines\Exceptions\RoutinePayloadInvalid;
use App\Bus\Routines\Models\RoutineEntry;
use App\Bus\Routines\Models\RoutineRun;
use App\Support\Reflection\Contracts\ReflectorFactory;
use Illuminate\Contracts\Container\Container;

final readonly class ActionDispatcher
{
    public function __construct(
        private Container $container,
        private ReflectorFactory $reflection,
        private RoutineRegistry $registry,
        private RoutinePayload $payload,
        private RoutineHistory $history,
    ) {}

    public function describe(Action $action): RequestDescription
    {
        $definition = $this->registry->forAction($action);
        $input = $this->payload->actionInput($definition, $action);

        return new RequestDescription($definition->type, $input);
    }

    public function advance(RoutineRun $run, RoutineEntry $entry, Action $action): RoutineOutcome
    {
        $definition = $this->registry->forAction($action);

        if ($entry->status === EntryStatus::Completed) {
            $stored = $entry->result;

            if ($entry->outcome_tag === OutcomeTag::Thrown && $entry->failure_code !== null) {
                return RoutineOutcome::failed($entry->failure_code);
            }

            if ($stored === null || $entry->outcome_tag !== OutcomeTag::Returned) {
                throw RoutinePayloadInvalid::forType($definition->type->key());
            }

            $replayed = $this->payload->replay($definition->output, $definition->type->version, $stored);

            return RoutineOutcome::returned($replayed);
        }

        if (! $this->history->canSend($action)) {
            return RoutineOutcome::pending();
        }

        $identity = new ActionIdentity($entry->id, ActionDirection::Forward);

        try {
            $outcome = $this->execute($definition, $action, $identity);
        } catch (RoutineActionFailed $failure) {
            $this->history->recordFailure($run, $entry, $failure->failureCode);

            return RoutineOutcome::failed($failure->failureCode);
        }

        return $this->settle($run, $entry, $definition, $outcome);
    }

    public function settle(
        RoutineRun $run,
        RoutineEntry $entry,
        ActionDefinition $definition,
        ActionResult $outcome,
    ): RoutineOutcome {
        $result = $this->payload->freeze($definition->output, $definition->type->version, $outcome->result);
        $inverse = null;

        if ($outcome->inverse !== null) {
            $inverse = $this->describe($outcome->inverse);
        }

        $this->history->complete($run, $entry, $result, $inverse, $outcome->discharge);

        $replayed = $this->payload->replay($definition->output, $definition->type->version, $result);

        return RoutineOutcome::returned($replayed);
    }

    public function undo(RoutineEntry $entry, RequestDescription $inverse): bool
    {
        $definition = $this->registry->actionDefinition($inverse->type);
        $action = $this->payload->storedAction($definition, $inverse);

        if (! $this->history->canSend($action)) {
            return false;
        }

        $identity = new ActionIdentity($entry->id, ActionDirection::Undo);
        $result = $this->execute($definition, $action, $identity);
        $this->payload->freeze($definition->output, $definition->type->version, $result->result);
        $entry->completeInverse();

        return true;
    }

    public function execute(ActionDefinition $definition, Action $action, ActionIdentity $identity): ActionResult
    {
        $handler = $this->container->make($definition->handler);
        $method = $this->reflection->make($definition->handler)->method('run');
        $result = $method->invokeOn($handler, $action->input, $identity);

        if (! $result instanceof ActionResult) {
            throw RoutinePayloadInvalid::forType($definition->type->key());
        }

        return $result;
    }
}
