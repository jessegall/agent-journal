<?php

declare(strict_types=1);

namespace App\Resolvers\Accounts\Concerns;

use App\Accounts\Models\SignInAttempt;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of SignInAttemptResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait SignInAttemptResolverIdeSupport
{
    /**
     * @return class-string<SignInAttempt>
     */
    public static function modelClass(): string
    {
        return SignInAttempt::class;
    }

    /**
     * The SignInAttempt of the id; a missing one is refused by name.
     *
     * @return SignInAttemptResolver<SignInAttempt>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The SignInAttempt of the id, or none.
     *
     * @return SignInAttemptResolver<Option<SignInAttempt>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every SignInAttempt of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return SignInAttemptResolver<Collection<int, SignInAttempt>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
