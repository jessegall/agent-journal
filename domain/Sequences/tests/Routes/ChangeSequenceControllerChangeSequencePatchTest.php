<?php

declare(strict_types=1);

namespace Domain\Sequences\Tests\Routes;

use Domain\Sequences\Commands\ChangeSequence\ChangeSequenceCommand;
use Domain\Sequences\Commands\DefineSequence\DefineSequenceCommand;
use Domain\Sequences\Data\SequenceStepData;
use Domain\Sequences\SequencesDomain;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * The owner changes the steps of a sequence at the version they opened.
 */
#[TestsRoute('PATCH', 'sequences.change-sequence')]
final class ChangeSequenceControllerChangeSequencePatchTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(SequencesDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        $sequenceId = $journal->run(new DefineSequenceCommand('Release', [
            SequenceStepData::from(['id' => 'build', 'title' => 'Build', 'runsWhen' => 'held', 'doneWhen' => 'green']),
        ], TestProjectFactory::localOwner()->key()))->get()->id;

        return RouteCall::as(Caller::User)
            ->parameters(['sequence' => $sequenceId])
            ->payload([
                'name' => 'Release',
                'version' => 1,
                'steps' => [['id' => 'build', 'title' => 'Build', 'runs_when' => 'held', 'done_when' => 'green']],
            ])
            ->expects(ChangeSequenceCommand::class, [
                'sequenceId' => $sequenceId,
                'openedVersion' => 1,
                'name' => 'Release',
                'steps' => [SequenceStepData::from(['id' => 'build', 'title' => 'Build', 'runsWhen' => 'held', 'doneWhen' => 'green'])],
            ]);
    }
}
