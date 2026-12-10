<?php

declare(strict_types=1);

namespace Domain\Problems\Tests\Routes;

use Domain\Problems\Commands\RequestProblemHelp\RequestProblemHelpCommand;
use Domain\Problems\Data\ProblemHelpAddress;
use Domain\Problems\ProblemsDomain;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner's handoff reaches AskAboutProblem and the page gets back the chat; anyone else is refused before the
 * route, and a handoff naming both an agent and a new agent's program does not validate.
 */
#[TestsRoute('POST', 'problems.help')]
final class RequestProblemHelpControllerHelpPostTest extends GuardedRouteEntryTestCase
{
    /**
     * The domain this test uses beside core.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ProblemsDomain::class);
    }

    private const string PROBLEM = '01jpr0b1em0000000000000001';

    private const string AGENT = '01jagent000000000000000001';

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->payload(['id' => self::PROBLEM, 'version' => 1, 'actorId' => self::AGENT, 'note' => 'a note'])
            ->expects(RequestProblemHelpCommand::class)
            ->reply(RequestProblemHelpCommand::class, ProblemHelpAddress::at('/?window=chat'))
            ->hiddenFrom('Member');
    }
}
