<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\ChangeProblem;

use App\Actors\ActorReference;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Problems\Commands\Support\ProblemCommandHandler;
use Domain\Problems\Dtos\ProblemItemAction;
use Domain\Problems\Enums\ProblemItemActionType;
use Domain\Problems\Models\Problem;
use Domain\Problems\Models\ProblemIgnore;
use Domain\Problems\Resolvers\ProblemResolver;
use Illuminate\Database\Eloquent\Collection;
use PhpOption\Option;

/**
 * Hides or shows a problem at the version the owner saw, or shows all problems they hid.
 */
final readonly class ChangeProblemHandler extends ProblemCommandHandler
{
    private const int CHUNK_LIMIT = 100;

    /**
     * @param  ProblemResolver<Problem>  $problem
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('change.problemId'), Lock]
        private ProblemResolver $problem,

    ) {}

    public function handle(ChangeProblemCommand $command): void
    {
        $change = $command->change;
        $owner = $command->dispatchedBy();

        if (! $change instanceof ProblemItemAction) {
            $this->showAll($owner);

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

    private function showAll(ActorReference $owner): void
    {
        ProblemIgnore::query()->byActor($owner)->chunkById(self::CHUNK_LIMIT, $this->showEach(...));
    }

    /**
     * @param  Collection<int, ProblemIgnore>  $ignores
     */
    private function showEach(Collection $ignores): void
    {
        $ignores->each(static fn (ProblemIgnore $ignore) => $ignore->show());
    }
}
