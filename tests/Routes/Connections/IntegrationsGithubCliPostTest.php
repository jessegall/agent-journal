<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Connections\Integrations\Commands\AttachGithubCli\AttachGithubCliCommand;
use App\Connections\Integrations\Commands\ForgetGithubCliAnswer\ForgetGithubCliAnswerCommand;
use App\Connections\Integrations\Commands\StartGithubCliConnect\StartGithubCliConnectCommand;
use App\Hosts\Protocol\HostRefusal;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Hosts\TestHostInstruction;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner connects GitHub through the GitHub CLI: the machine host's run is asked for, its answer read once it came,
 * the account attached from it and the answer let go of the token.
 */
#[TestsRoute('POST', 'connections.integrations.github-cli')]
final class IntegrationsGithubCliPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->enrollHost('Mac', [base_path()]);
        $instructionId = $journal->asOwner(new StartGithubCliConnectCommand());
        $journal->hostInstruction($journal->hostInstructionsOn('Mac')[0], fn (TestHostInstruction $run) => $run
            ->refuse(HostRefusal::NotAdmitted));

        return RouteCall::as(Caller::User)
            ->reply(StartGithubCliConnectCommand::class, $instructionId)
            ->reply(AttachGithubCliCommand::class, '01JQ3X5V7Z9B2D4F6H8K0M2N4P')
            ->expects(StartGithubCliConnectCommand::class)
            ->expects(AttachGithubCliCommand::class, ['instructionId' => $instructionId])
            ->expects(ForgetGithubCliAnswerCommand::class, ['instructionId' => $instructionId]);
    }
}
