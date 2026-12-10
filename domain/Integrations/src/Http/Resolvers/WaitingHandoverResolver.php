<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Domain\Integrations\Dtos\Support\CodeDigestSelection;
use Domain\Integrations\Models\GithubHandover;
use Domain\Integrations\Resolvers\GithubHandoverResolver;
use PhpOption\Option;

/**
 * Whether a GitHub handover, whoever started it, waits on the one-time code with this digest.
 *
 * @extends AbstractResolver<bool>
 */
final class WaitingHandoverResolver extends AbstractResolver
{
    /**
     * @param  GithubHandoverResolver<Option<GithubHandover>>  $handover
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly GithubHandoverResolver $handover,

        // ----------[ Dependencies ]----------

        private readonly CodeDigestSelection $page,

    ) {}

    /**
     * The resolver of whether a handover waits on this code.
     */
    public static function on(string $codeDigest): self
    {
        $selection = new CodeDigestSelection($codeDigest);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    protected function resolveValue(): bool
    {
        return $this->handover->acrossActors()->waitingOn($this->page->codeDigest)->exists();
    }
}
