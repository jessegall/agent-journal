<?php

declare(strict_types=1);

namespace Domain\Sequences\Tests\Routes;

use Domain\Sequences\Commands\StartSequenceRun\StartSequenceRunCommand;
use Domain\Sequences\SequencesDomain;
use Illuminate\Support\Str;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'sequences.start-run')]
final class StartSequenceRunControllerStartRunPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(SequencesDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->agent('Writer');
        $sequence = strtolower((string) Str::ulid());
        $session = $journal->sessionOf('Writer')->id;

        return RouteCall::as(Caller::User)
            ->parameters(['sequence' => $sequence])
            ->payload(['session' => $session])
            ->reply(StartSequenceRunCommand::class, strtolower((string) Str::ulid()))
            ->expects(StartSequenceRunCommand::class, ['sequenceId' => $sequence, 'sessionId' => $session]);
    }
}
