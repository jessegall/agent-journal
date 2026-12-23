<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Sessions\Contracts\RunSubjectResolver;
use App\Engine\Sessions\Exceptions\RunSubjectMissing;

/**
 * Resolves the record a driver run works for to its subject.
 */
final readonly class RunSubjectReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The subject of a run that works for this record.
     */
    public function subjectOf(string $recordId): string
    {
        $resolvers = $this->journal->extensions()->implementing(RunSubjectResolver::class)->make();
        $resolver = $resolvers[0] ?? throw RunSubjectMissing::unresolved();

        return $resolver->subjectOf($recordId);
    }
}
