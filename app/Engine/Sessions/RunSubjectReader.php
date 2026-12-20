<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Sessions\Contracts\RunSubjectResolver;
use App\Engine\Sessions\Exceptions\RunSubjectMissing;

/**
 * Reads the subject of a driver run from the inbox it works for, through the resolver a core domain offers.
 */
final readonly class RunSubjectReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The subject of a run that works for the inbox.
     */
    public function subjectOf(string $inboxId): string
    {
        $resolvers = $this->journal->extensions()->implementing(RunSubjectResolver::class)->make();
        $resolver = $resolvers[0] ?? throw RunSubjectMissing::unresolved();

        return $resolver->subjectOf($inboxId);
    }
}
