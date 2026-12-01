<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\StartGithubCliConnect;

use App\Bus\Contracts\CommandHandler;
use App\Connections\Exceptions\GithubCliRefused;
use App\Hosts\Commands\RunLimited\RunLimitedCommand;
use App\Hosts\Values\LimitedRun;
use App\Models\Projects\Host;
use Generator;

/**
 * Runs `gh auth token` on the machine host, in its owner's home and with the folders gh is installed in on its PATH;
 * only the token reaches the run's output.
 */
final readonly class StartGithubCliConnectHandler implements CommandHandler
{
    public const string GATE = 'github-cli';

    private const string TOKEN_LINE = 'PATH="/opt/homebrew/bin:/usr/local/bin:$HOME/.local/bin:$PATH" '
        .'exec gh auth token --hostname github.com 2>/dev/null';

    private const int DEADLINE_MS = 8000;

    private const int OUTPUT_LIMIT = 4096;

    private const int BUDGET_MS = 10000;

    /**
     * @return Generator<int, RunLimitedCommand, string, string>
     *
     * @throws GithubCliRefused
     */
    public function handle(StartGithubCliConnectCommand $command): Generator
    {
        $host = Host::findMachineHost()->getOrThrow(GithubCliRefused::noMachineHost());

        $run = new LimitedRun(
            ['/bin/sh', '-c', self::TOKEN_LINE],
            $host->startFolder(),
            self::DEADLINE_MS,
            self::OUTPUT_LIMIT,
        );

        return yield new RunLimitedCommand($host->id, self::GATE, [], [$run], self::BUDGET_MS);
    }
}
