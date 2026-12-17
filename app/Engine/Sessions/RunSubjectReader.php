<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Domains\DomainObjectResolver;
use App\Engine\Sessions\Contracts\RunSubjectResolver;
use App\Engine\Sessions\Contracts\RunSubjectResolverProvider;
use App\Engine\Sessions\Exceptions\RunSubjectMissing;

/**
 * Reads the subject of a driver run from the chat it works in, through the resolver a core domain offers.
 */
final readonly class RunSubjectReader
{
    public function __construct(private DomainObjectResolver $objects) {}

    /**
     * The subject of a run that works in the chat of the inbox.
     */
    public function subjectOf(string $inboxId): string
    {
        $resolvers = $this->objects->objectsOf(RunSubjectResolverProvider::class, self::resolversOf(...));
        $resolver = $resolvers[0] ?? throw new RunSubjectMissing();

        return $resolver->subjectOf($inboxId);
    }

    /**
     * The resolvers of run subjects the domain offers.
     *
     * @param  RunSubjectResolverProvider  $domain
     * @return list<class-string<RunSubjectResolver>>
     */
    private static function resolversOf(RunSubjectResolverProvider $domain): array
    {
        return $domain->runSubjectResolvers();
    }
}
