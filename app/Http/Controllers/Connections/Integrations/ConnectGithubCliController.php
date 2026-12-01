<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections\Integrations;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Connections\Integrations\Commands\AttachGithubCli\AttachGithubCliCommand;
use App\Connections\Integrations\Commands\ForgetGithubCliAnswer\ForgetGithubCliAnswerCommand;
use App\Connections\Integrations\Commands\StartGithubCliConnect\StartGithubCliConnectCommand;
use App\Hosts\HostAnswerWait;
use Illuminate\Http\RedirectResponse;

/**
 * Connects GitHub through the GitHub CLI on the owner's machine: the machine host is asked for gh's token, its answer
 * awaited outside any transaction, the account connected from it, and the answer let go of the token in a transaction
 * of its own, made or refused; the page is shown again with the result.
 */
final readonly class ConnectGithubCliController
{
    /**
     * Long enough for the host to claim and run the short run, within the instruction's own expiry.
     */
    private const int ANSWER_WAIT_MS = 12000;

    #[Dispatches(AttachGithubCliCommand::class)]
    #[Dispatches(StartGithubCliConnectCommand::class)]
    #[Dispatches(ForgetGithubCliAnswerCommand::class)]
    public function __invoke(CommandBus $commands, HostAnswerWait $answers): RedirectResponse
    {
        $instructionId = $commands->run(new StartGithubCliConnectCommand());
        $answers->await($instructionId, self::ANSWER_WAIT_MS);
        self::attachAndForgetAnswer($commands, $instructionId);

        return back();
    }

    /**
     * Attaches the account gh answered with, and forgets that answer, which holds its token, whether or not it attached.
     */
    private static function attachAndForgetAnswer(CommandBus $commands, string $instructionId): void
    {
        try {
            $commands->run(new AttachGithubCliCommand($instructionId));
        } finally {
            $commands->run(new ForgetGithubCliAnswerCommand($instructionId));
        }
    }
}
