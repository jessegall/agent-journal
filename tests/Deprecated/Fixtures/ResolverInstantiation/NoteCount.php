<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverInstantiation;

use App\Deprecated\Support\Resolver\CallbackResolver;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Tests\Fixtures\ModelQueryOwnership\Resolvers\NoteCountResolver;

/**
 * One resolver made with new, which is found, beside a callback resolver and one the factory makes, which are not.
 */
final class NoteCount
{
    public function madeWithNew(): int
    {
        return new NoteCountResolver()->resolve();
    }

    public function madeByTheFactory(): int
    {
        return ResolverFactory::make(NoteCountResolver::class)->resolve();
    }

    public function madeAsACallback(): int
    {
        return new CallbackResolver(static fn (): int => 1)->resolve();
    }
}
