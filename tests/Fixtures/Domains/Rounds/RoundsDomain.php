<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Rounds;

use App\Assignments\Contracts\AutoAssignmentProvider;
use App\Assignments\CandidatesDefinition;
use App\Domains\Concerns\HasAssignableRecords;
use App\Domains\Domain;
use App\Support\Exports;
use Tests\Fixtures\Domains\Errands\ErrandsDomain;
use Tests\Fixtures\Domains\Errands\OpenErrandCandidates;

/**
 * A fixture domain that requires Errands and declares candidates of its errands, with no record type of its own.
 */
final class RoundsDomain extends Domain implements AutoAssignmentProvider
{
    use HasAssignableRecords;

    public function description(): string
    {
        return 'A fixture domain that declares a pool of another domain\'s records.';
    }

    public function requires(): array
    {
        return [ErrandsDomain::class];
    }

    public function exports(): Exports
    {
        return Exports::make()
            ->build();
    }

    public function autoAssigners(): array
    {
        return [];
    }

    public function assignmentCandidates(): array
    {
        return [
            new CandidatesDefinition('rounds.errands', ErrandsDomain::ERRAND, OpenErrandCandidates::class, 'Errands on a round'),
        ];
    }
}
