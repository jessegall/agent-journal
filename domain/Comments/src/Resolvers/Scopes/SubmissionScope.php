<?php

declare(strict_types=1);

namespace Domain\Comments\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\ResolverContext;

/**
 * Keeps the comment the signed-in actor submitted under the submission key of what the method is handed.
 */
final readonly class SubmissionScope implements Scope
{
    public function predicate(): string
    {
        return 'submittedAs';
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $author = ActorReference::of($context->authenticatedActor());
        $key = $context->value(new Bind('submissionKey'));

        $query->{$this->predicate()}($author, $key);
    }
}
