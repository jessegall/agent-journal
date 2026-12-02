<?php

declare(strict_types=1);

namespace App\Values;

use App\CommandRules\Enums\StepType;
use App\Processes\Exceptions\StartProcessRefused;
use App\Processes\Values\PlanStep;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;

/**
 * What a known, completely read command line runs, lowered from its syntax tree: the
 * root step and the digest of the tree it came from. Every node is planned before the first side effect, and no step
 * holds a reassembled shell string.
 */
final class ExecutionPlan extends Data
{
    public function __construct(
        public readonly PlanStep $root,
        #[MapName('tree_digest')]
        public readonly string $treeDigest,
    ) {}

    /**
     * The digest of the whole lowered plan in its canonical form, steps, words, redirects and bindings with the tree's
     * own digest, which the journal stores at admission and a fetch computes again before anything starts.
     */
    public function canonicalDigest(): string
    {
        return hash('sha256', 'execution-plan-1'."\0".json_encode($this->toArray(), JSON_THROW_ON_ERROR));
    }

    /**
     * @return list<PlanStep>
     */
    public function steps(): array
    {
        return $this->root->flatten();
    }

    /**
     * Whether the plan's only action starts a child in the background, so its root ends with zero whatever the child
     * does later: its success says only that the requested plan finished.
     */
    public function startsOnlyInBackground(): bool
    {
        $actions = $this->actions();

        return count($actions) === 1 && $actions[0]->type === StepType::Background;
    }

    /**
     * The plan's one simple command, which a watched run executes itself with no shell around it: no list, pipe,
     * redirect, assignment, substitution or builtin.
     *
     * @throws StartProcessRefused
     */
    public function watchedCommand(): PlanStep
    {
        $actions = $this->actions();

        if (count($actions) !== 1 || ! $actions[0]->isSimpleCommand()) {
            throw StartProcessRefused::notOneCommand();
        }

        return $actions[0];
    }

    /**
     * The words of the plan's one simple command.
     *
     * @return list<string>
     *
     * @throws StartProcessRefused
     */
    public function watchedArguments(): array
    {
        return $this->watchedCommand()->literalArguments();
    }

    /**
     * The steps the plan runs at its top, looking through one sequence or group around them.
     *
     * @return list<PlanStep>
     */
    private function actions(): array
    {
        if (in_array($this->root->type, [StepType::Sequence, StepType::Group], true)) {
            return $this->root->children;
        }

        return [$this->root];
    }
}
