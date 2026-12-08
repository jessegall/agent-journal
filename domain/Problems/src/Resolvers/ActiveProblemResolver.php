<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Problems\Data\ProblemSubject;
use Domain\Problems\Dtos\Support\ProblemSubjectSelection;
use Domain\Problems\Models\Problem;
use PhpOption\Option;

/**
 * The active problem of a subject, locked for a change; none while the subject has none.
 *
 * @extends AbstractResolver<Option<Problem>>
 */
final class ActiveProblemResolver extends AbstractResolver
{
    /**
     * @param  ProblemResolver<Option<Problem>>  $problem
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock, Scoped(ProblemResolver::ACTIVE_FOR)]
        private readonly ProblemResolver $problem,

    ) {}

    /**
     * The resolver of the subject's active problem.
     */
    public static function of(ProblemSubject $subject): self
    {
        $selection = new ProblemSubjectSelection($subject);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<Problem>
     */
    protected function resolveValue(): Option
    {
        return $this->problem->resolve();
    }
}
