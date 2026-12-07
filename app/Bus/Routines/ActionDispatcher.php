<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Enums\ActionDirection;
use App\Bus\Routines\Enums\EntryStatus;
use App\Bus\Routines\Enums\OutcomeTag;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Bus\Routines\Exceptions\RoutineActionWaiting;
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
            return $this->replay($definition, $entry);
        }

        if (! $this->history->canSend($action)) {
            return RoutineOutcome::pending();
        }

        return $this->send($run, $entry, $action, $definition);
    }

    private function replay(ActionDefinition $definition, RoutineEntry $entry): RoutineOutcome
    {
        $stored = $entry->result;

        if ($this->hasRecordedFailure($entry)) {
            return RoutineOutcome::failed($entry->failure_code);
        }

        if ($this->hasNoReturnedResult($stored, $entry)) {
            throw RoutinePayloadInvalid::forType($definition->type->key());
        }

        $replayed = $this->payload->replay($definition->output, $definition->type->version, $stored);

        return RoutineOutcome::returned($replayed);
    }

    private function send(
        RoutineRun $run,
        RoutineEntry $entry,
        Action $action,
        ActionDefinition $definition,
    ): RoutineOutcome {
        $identity = new ActionIdentity($entry->id, ActionDirection::Forward);

        try {
            $outcome = $this->execute($definition, $action, $identity);
        } catch (RoutineActionWaiting) {
            return RoutineOutcome::pending();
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

        $this->runInverse($entry, $definition, $action);

        return true;
    }

    private function runInverse(RoutineEntry $entry, ActionDefinition $definition, Action $action): void
    {
        $identity = new ActionIdentity($entry->id, ActionDirection::Undo);
        $result = $this->execute($definition, $action, $identity);
        $this->payload->freeze($definition->output, $definition->type->version, $result->result);
        $entry->completeInverse();
    }

    public function execute(ActionDefinition $definition, Action $action, ActionIdentity $identity): ActionResult
    {
        $handler = $this->container->make($definition->handler);
        $method = $this->reflection->make($definition->handler)->method('run');

        $arguments = $definition->usesIdentity ? [
            $action->input,
            $identity,
        ] : [$action->input];

        $result = $method->invokeOn($handler, ...$arguments);

        if (! $this->isActionResult($result)) {
            throw RoutinePayloadInvalid::forType($definition->type->key());
        }

        return $result;
    }

    /** @phpstan-assert-if-true ActionResult $result */
    private function isActionResult(mixed $result): bool
    {
        return $result instanceof ActionResult;
    }

    private function hasRecordedFailure(RoutineEntry $entry): bool
    {
        return $entry->outcome_tag === OutcomeTag::Thrown && $entry->failure_code !== null;
    }

    /**
     * @param  array<string, mixed>|null  $stored
     *
     * @phpstan-assert-if-false !=null $stored
     */
    private function hasNoReturnedResult(array|null $stored, RoutineEntry $entry): bool
    {
        return $stored === null || $entry->outcome_tag !== OutcomeTag::Returned;
    }
}
