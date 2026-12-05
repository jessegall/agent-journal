<?php

declare(strict_types=1);

namespace Tests\Routes\Problems;

use App\Problems\Commands\RequestAboutProblem\RequestAboutProblemCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner's handoff reaches AskAboutProblem and the page gets back the chat; anyone else is refused before the
 * route, and a handoff naming both an agent and a new agent's program does not validate.
 */
#[TestsRoute('POST', 'problems.help')]
final class RequestAboutProblemControllerHelpPostTest extends GuardedRouteEntryTestCase
{
    private const string PROBLEM = '01jpr0b1em0000000000000001';

    private const string AGENT = '01jagent000000000000000001';

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->payload(['id' => self::PROBLEM, 'version' => 1, 'actorId' => self::AGENT, 'note' => 'a note'])
            ->expects(RequestAboutProblemCommand::class)
            ->reply(RequestAboutProblemCommand::class, '/?window=chat')
            ->hiddenFrom('Member');
    }
}
