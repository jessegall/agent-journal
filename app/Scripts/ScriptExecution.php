<?php

declare(strict_types=1);

namespace App\Scripts;

use App\Access\Data\AccessPolicy;
use App\Access\Data\ResourceRequest;
use App\Access\Dtos\AccessOperationDeclaration;
use App\Actors\Contracts\AgentTextRenderer;
use App\Scripts\Contracts\ScriptExecution as ScriptExecutionContract;
use App\Scripts\Data\BooleanOperand;
use App\Scripts\Data\NamedCommand;
use App\Scripts\Data\ScriptCondition;
use App\Scripts\Dtos\ObjectRead;
use App\Scripts\Dtos\ScriptContext;
use App\States\Engine\Dtos\StepOutcome;

/**
 * Takes one step of a profile run: a condition is read through the run's objects, a command waits for the host to
 * run it, and guidance hands the stop back to the actor.
 */
final readonly class ScriptExecution implements ScriptExecutionContract
{
    /**
     * The most characters of evidence a step keeps.
     */
    private const int EVIDENCE_LIMIT = 2000;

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

        if (! $decision->isAllowed) {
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

    public function check(ScriptCondition $condition): StepOutcome
    {
        return $condition->check($this->read(...));
    }

    public function branch(ScriptCondition $condition): StepOutcome
    {
        return $condition->branch($this->read(...));
    }

    public function yieldToActor(string $guidance): StepOutcome
    {
        return StepOutcome::completed('returned', $guidance);
    }

    public function recordEvidence(string $text): StepOutcome
    {
        return StepOutcome::completed('passed', mb_substr($text, 0, self::EVIDENCE_LIMIT));
    }

    private function read(BooleanOperand $condition): ObjectRead
    {
        return $this->reader->member($condition->object, $condition->member, $this->context);
    }
}
