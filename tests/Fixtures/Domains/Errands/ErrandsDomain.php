<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Errands;

use App\Assignments\AutoAssignerDefinition;
use App\Assignments\Contracts\AssignableContributor;
use App\Assignments\Contracts\AutoAssignmentProvider;
use App\Assignments\CandidatesDefinition;
use App\Support\Eloquent\Concerns\HasAssignables;
use App\Support\Domain;
use App\Support\Exports;

/**
 * A fixture domain whose errands actors hold, with an auto-assigner and candidates of open errands.
 */
final class ErrandsDomain extends Domain implements AssignableContributor, AutoAssignmentProvider
{
    use HasAssignables;

    public const string ERRAND = 'errands.errand';

    public function description(): string
    {
        return 'A fixture domain that declares an assignable type, its auto-assigner and a pool.';
    }

    public function requires(): array
    {
        return [];
    }

    public function exports(): Exports
    {
        return Exports::make()
            ->build();
    }

    public function assignables(): array
    {
        return [self::ERRAND => ErrandAssignables::class];
    }

    public function autoAssigners(): array
    {
        return [new AutoAssignerDefinition(self::ERRAND, ErrandAssigner::class, ErrandWork::class)];
    }

    public function assignmentCandidates(): array
    {
        return [new CandidatesDefinition('errands.open', self::ERRAND, OpenErrandCandidates::class, 'Open errands')];
    }
}
