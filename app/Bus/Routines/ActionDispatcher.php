<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Exceptions\RoutinePayloadInvalid;
use App\Bus\Routines\Models\RoutineEntry;
use App\Bus\Routines\Models\RoutineRun;
use Illuminate\Contracts\Container\Container;
use ReflectionMethod;

final readonly class ActionDispatcher
{
    public function __construct(
        private Container $container,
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

    public function advance(RoutineRun $run, RoutineEntry $entry, Action $action): mixed
    {
        $definition = $this->registry->forAction($action);

        if ($entry->status === EntryStatus::Completed) {
            $stored = $entry->result;

            if ($stored === null || $entry->outcome_tag !== OutcomeTag::Returned) {
                throw RoutinePayloadInvalid::forType($definition->type->key());
            }

            return $this->payload->replay($definition->output, $definition->type->version, $stored);
        }

        $identity = new ActionIdentity($entry->id, ActionDirection::Forward);
        $result = $this->perform($definition, $action, $identity);
        $answer = $this->payload->freeze($definition->output, $definition->type->version, $result->answer);
        $inverse = $result->inverse === null ? null : $this->describe($result->inverse);
        $this->history->complete($run, $entry, $answer, $inverse);

        return $this->payload->replay($definition->output, $definition->type->version, $answer);
    }

    private function perform(ActionDefinition $definition, Action $action, ActionIdentity $identity): ActionResult
    {
        $handler = $this->container->make($definition->handler);
        $method = new ReflectionMethod($handler, 'perform');
        $result = $method->invoke($handler, $action->input, $identity);

        if (! $result instanceof ActionResult) {
            throw RoutinePayloadInvalid::forType($definition->type->key());
        }

        return $result;
    }
}
