<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Actors\ActorReference;
use App\Resolvers\Dtos\Support\ActorRequestSelection;
use App\Skills\Models\SkillRequest;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The actor's earlier skill write under a request id; none when it sent none.
 *
 * @extends AbstractResolver<Option<SkillRequest>>
 *
 * @deprecated
 */
final class ActorSkillRequestResolver extends AbstractResolver
{
    /**
     * @param  SkillRequestResolver<Option<SkillRequest>>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly SkillRequestResolver $request,

        // ----------[ Dependencies ]----------

        private readonly ActorRequestSelection $page,

    ) {}

    /**
     * The resolver of the actor's write under this request id.
     */
    public static function of(ActorReference $actor, string $requestId): self
    {
        $selection = new ActorRequestSelection($actor, $requestId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Option<SkillRequest>
     */
    protected function resolveValue(): Option
    {
        return $this->request->byActor($this->page->actor)->ofRequest($this->page->requestId)->resolve();
    }
}
