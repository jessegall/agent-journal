<?php

declare(strict_types=1);

namespace Tests\Routes\Problems;

use App\Problems\Commands\AskAboutProblem\AskAboutProblemCommand;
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
final class ProblemsHelpPostTest extends GuardedRouteEntryTestCase
{
    private const string PROBLEM = '01jproblem0000000000000001';

    private const string AGENT = '01jagent000000000000000001';

    public function test_an_agent_and_a_new_agent_at_once_do_not_validate(): void
    {
        $this->journal->owner();

        $this->journal->route('POST', 'problems.help', payload: [
            'id' => self::PROBLEM,
            'version' => 1,
            'actorId' => self::AGENT,
            'driver' => 'claude-code',
            'model' => 'opus',
        ])->assertSessionHasErrors('actorId');
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->payload(['id' => self::PROBLEM, 'version' => 1, 'actorId' => self::AGENT, 'note' => 'a note'])
            ->expects(AskAboutProblemCommand::class)
            ->reply(AskAboutProblemCommand::class, '/?window=chat')
            ->hiddenFrom('Member');
    }
}
