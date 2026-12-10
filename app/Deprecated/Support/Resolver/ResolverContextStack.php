<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver;

use App\Deprecated\Actors\Contracts\CurrentActor;
use Closure;
use App\Deprecated\Support\Resolver\ResolverContext;

/**
 * The running entries of one request, innermost last: a command's handler or a page's prop pushes its own while it is
 * built and runs, so every resolver the container makes for it reads inside its class's scopes with that entry's values.
 * Outside any entry, the current one holds only who is signed in.
 *
 * @deprecated
 */
final class ResolverContextStack
{
    /**
     * @var list<ResolverContext>
     */
    private array $contexts = [];

    public function __construct(private readonly CurrentActor $signedIn) {}

    /**
     * Runs the work with the context as the current one, and restores the one before it afterwards, even on a failure.
     *
     * @template R
     *
     * @param  Closure(): R  $work
     * @return R
     */
    public function within(ResolverContext $context, Closure $work): mixed
    {
        $this->contexts[] = $context;

        try {
            return $work();
        } finally {
            array_pop($this->contexts);
        }
    }

    public function current(): ResolverContext
    {
        $innermost = end($this->contexts);

        if ($innermost === false) {
            return ResolverContext::signedIn($this->signedIn, []);
        }

        return $innermost;
    }
}
