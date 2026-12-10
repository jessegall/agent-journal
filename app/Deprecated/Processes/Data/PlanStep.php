<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use App\Deprecated\Processes\Exceptions\ExecutionPlanRefused;
use App\Deprecated\Processes\Exceptions\StartProcessRefused;
use App\Deprecated\Shell\Enums\StepType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use App\Deprecated\Processes\Data\PlanWord;
use App\Deprecated\Processes\Data\PlanRedirect;
use App\Deprecated\Processes\Data\PlanStep;

/**
 * One step of an execution plan: what it does, the syntax node it comes from, the shell context it runs in, and for a
 * command or builtin its arguments, redirects and assignments. Steps in the same context see each other's cd and
 * assignments; a pipeline member, subshell, substitution or child shell gets a copy.
 *
 * @deprecated
 */
final class PlanStep extends Data
{
    /**
     * @param  list<PlanWord>  $argv
     * @param  list<PlanRedirect>  $redirects
     * @param  array<string, PlanWord>  $assignments
     * @param  list<PlanStep>  $children  substitutions first, in source order, before the command that uses them
     * @param  list<string>  $positional  $1, $2 ... of a child shell
     * @param  string  $operation  what its segment runs as: its rule's operation for a test, check or build, else its
     *                             first word
     */
    public function __construct(
        public readonly StepType $type,
        public readonly int $node,
        public readonly int $context,
        public readonly string $operation = '',
        #[DataCollectionOf(PlanWord::class)]
        public readonly array $argv = [],
        #[DataCollectionOf(PlanRedirect::class)]
        public readonly array $redirects = [],
        #[DataCollectionOf(PlanWord::class)]
        public readonly array $assignments = [],
        #[DataCollectionOf(PlanStep::class)]
        public readonly array $children = [],
        public readonly string $zero = '',
        public readonly array $positional = [],
    ) {}

    /**
     * Whether the step is one command that runs by itself: no redirect, assignment or substitution, and no builtin.
     */
    public function isSimpleCommand(): bool
    {
        return $this->type === StepType::Command
            && $this->children === []
            && $this->redirects === []
            && $this->assignments === [];
    }

    /**
     * The command's words as written, each one whole, spaces and empty words kept.
     *
     * @return list<string>
     *
     * @throws StartProcessRefused
     */
    public function literalArguments(): array
    {
        return array_map(
            fn (PlanWord $word) => $word->literal() ?? throw StartProcessRefused::notOneCommand(),
            $this->argv,
        );
    }

    /**
     * The lowered source of a child shell step, its last child.
     */
    public function innerShell(): self
    {
        $inner = array_last($this->children);

        if ($this->isPlanStep($inner)) {
            return $inner;
        }

        throw ExecutionPlanRefused::unsupportedNode('shell without a source', $this->node);
    }

    /**
     * Every step in run order: this one's children first, then the step itself.
     *
     * @return list<PlanStep>
     */
    public function flatten(): array
    {
        $childSteps = array_map(fn (self $child) => $child->flatten(), $this->children);

        return [
            ...array_merge(...$childSteps),
            $this,
        ];
    }

    /** @phpstan-assert-if-true self $inner */
    private function isPlanStep(PlanStep|null $inner = null): bool
    {
        return $inner instanceof self;
    }
}
