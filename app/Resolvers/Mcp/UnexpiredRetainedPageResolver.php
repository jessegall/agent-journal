<?php

declare(strict_types=1);

namespace App\Resolvers\Mcp;

use App\Mcp\Models\RetainedPage;
use App\Records\Dtos\Support\IdMomentSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Carbon\CarbonImmutable;
use PhpOption\Option;

/**
 * The retained page of this id that has not expired at the moment; none when it is missing or expired.
 *
 * @extends AbstractResolver<Option<RetainedPage>>
 */
final class UnexpiredRetainedPageResolver extends AbstractResolver
{
    /**
     * @param  RetainedPageResolver<Option<RetainedPage>>  $page
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind('id'), Scoped(RetainedPageResolver::UNEXPIRED_AT)]
        private readonly RetainedPageResolver $page,

    ) {}

    /**
     * The resolver of the retained page of this id, unexpired at the moment.
     */
    public static function withId(string $id, CarbonImmutable $moment): self
    {
        $selection = new IdMomentSelection($id, $moment);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<RetainedPage>
     */
    protected function resolveValue(): Option
    {
        return $this->page->resolve();
    }
}
