<?php

declare(strict_types=1);

namespace Domain\Scripts\Support;

use App\Deprecated\Access\Data\AccessPolicy;
use App\Deprecated\Access\Data\ResourceRequest;
use App\Deprecated\Access\Dtos\AccessDecision;
use App\Deprecated\Access\Dtos\AccessOperationDeclaration;
use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Deprecated\States\Engine\Dtos\StepOutcome;
use Domain\Scripts\Contracts\ScriptExecution as ScriptExecutionContract;
use Domain\Scripts\Data\BooleanOperand;
use Domain\Scripts\Data\NamedCommand;
use Domain\Scripts\Data\ScriptCondition;
use Domain\Scripts\Dtos\ObjectRead;
use Domain\Scripts\Dtos\ScriptContext;

/**
 * Takes one step of a script run: a condition is read through the run's objects, a command waits for the host to
 * run it, and guidance hands the stop back to the actor.
 *
 * @deprecated
 */
final readonly class ScriptExecution implements ScriptExecutionContract
{
    /**
     * The most characters of evidence a step keeps.
     */
    public function __construct(
        private ObjectReader $reader,
        private ScriptContext $context,
        private AccessPolicy $access,
        private string $step,
        private AgentTextRenderer $texts,
    ) {}

    /**
     * A command the profile's access grants waits for the host to run it once for this step; one it does not grant
     * fails before anything runs.
     */
    public function run(NamedCommand $command): StepOutcome
    {
        $decision = $this->access->decide(self::operationFor($command));

        if (! $this->isAllowed($decision)) {
            return StepOutcome::failed("RUN {$command->key} is refused: {$this->texts->render($decision->reason)}");
        }

        return StepOutcome::pending($this->step);
    }

    public static function operationFor(NamedCommand $command): AccessOperationDeclaration
    {
        return new AccessOperationDeclaration('script', 'profile.command:'.$command->key, $command->effects, [
            ResourceRequest::path('.'),
        ], [], 1);
    }

    public function requireCondition(ScriptCondition $condition): StepOutcome
    {
        return $condition->requirementOutcome($this->read(...));
    }

    public function branch(ScriptCondition $condition): StepOutcome
    {
        return $condition->branch($this->read(...));
    }

    public function yieldToActor(string $guidance): StepOutcome
    {
        return StepOutcome::completed('returned', $guidance);
    }

    private function read(BooleanOperand $condition): ObjectRead
    {
        return $this->reader->member($condition->object, $condition->member, $this->context);
    }

    private function isAllowed(AccessDecision $decision): bool
    {
        return (bool) ($decision->isAllowed);
    }
}
