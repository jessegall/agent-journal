<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelReads\Resolvers;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;

/**
 * A resolver that builds itself from a selection: a model's reads stand on its one resolver, so this one is found.
 *
 * @extends AbstractResolver<string>
 */
final class KeyedNoteResolver extends AbstractResolver
{
    public static function withKey(string $key): self
    {
        return ResolverFactory::build(self::class, ResolverContext::of(['page' => $key]));
    }

    protected function resolveValue(): string
    {
        return '';
    }
}
