<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

/**
 * A domain that says what a driver run working in a chat is about, beside its own registrations.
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
