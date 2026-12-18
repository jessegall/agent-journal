<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

/**
 * A domain that registers the resolver of a driver run's subject.
 */
interface RunSubjectResolverProvider
{
    /**
     * The resolvers of run subjects the domain offers.
     *
     * @return list<class-string<RunSubjectResolver>>
     */
    public function runSubjectResolvers(): array;
}
