<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Problems\Dtos\Support\ProblemKeySelection;
use Domain\Problems\Models\Problem;
use Illuminate\Support\Collection;

/**
 * Which of these keys an active problem holds.
 *
 * @extends AbstractResolver<list<string>>
 *
 * @deprecated
 */
final class ActiveProblemKeyResolver extends AbstractResolver
{
    /**
     * @param  ProblemResolver<Collection<int, Problem>>  $problems
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly ProblemResolver $problems,

        // ----------[ Dependencies ]----------

        private readonly ProblemKeySelection $page,

    ) {}

    /**
     * The resolver of the active keys among these.
     *
     * @param  list<string>  $keys
     */
    public static function among(array $keys): self
    {
        $selection = new ProblemKeySelection($keys);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return list<string>
     */
    protected function resolveValue(): array
    {
        $keys = $this->problems->active()->ofActiveKeys($this->page->keys)->resolve()->pluck('active_key')->unique();

        return array_values($keys->all());
    }
}
