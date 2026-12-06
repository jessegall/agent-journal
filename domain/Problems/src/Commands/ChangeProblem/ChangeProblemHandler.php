<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\ChangeProblem;

use App\Actors\ActorReference;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Problems\Commands\Support\ProblemCommandHandler;
use Domain\Problems\Dtos\ProblemItemAction;
use Domain\Problems\Enums\ProblemItemActionType;
use Domain\Problems\Models\Problem;
use Domain\Problems\Models\ProblemIgnore;
use Domain\Problems\Resolvers\ProblemResolver;
use Domain\Problems\Resolvers\Scopes\ProblemIgnoreActorScope;
use Illuminate\Support\Collection;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(Problem::class, [new ProblemIgnoreActorScope('dispatchedBy')])]

/**
 * Hides or shows a problem at the version the owner saw, or shows all problems they hid.
 */
final readonly class ChangeProblemHandler extends ProblemCommandHandler
{
    /**
     * @param  ProblemResolver<Problem>  $problem
     * @param  ProblemResolver<Collection<int, Problem>>  $problems
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('change.problemId'), Lock, Scoped]
        private ProblemResolver $problem,

        #[Resolve(Resolve::COLLECTION), Lock]
        private ProblemResolver $problems,

    ) {}

    public function handle(ChangeProblemCommand $command): void
    {
        $change = $command->change;
        $owner = $command->dispatchedBy();

        if (! $change instanceof ProblemItemAction) {
            $this->showAll();

            return;
        }

        $problem = $this->problem->resolve();
        $problem->assertCurrent($change->version->version);
        $ignore = $problem->ignoreOf($owner);

        if ($change->action === ProblemItemActionType::Ignore) {
            $this->hide($problem, $owner, $ignore);

            return;
        }

        if ($ignore->isDefined()) {
            $ignore->get()->show();
        }
    }

    /**
     * @param  Option<ProblemIgnore>  $ignore
     */
    private function hide(Problem $problem, ActorReference $owner, Option $ignore): void
    {
        if ($ignore->isDefined()) {
            $ignore->get()->accept($problem);

            return;
        }

        ProblemIgnore::create($problem, $owner);
    }

    private function showAll(): void
    {
        foreach ($this->problems->resolve() as $problem) {
            foreach ($problem->ignores as $ignore) {
                $ignore->show();
            }
        }
    }
}
