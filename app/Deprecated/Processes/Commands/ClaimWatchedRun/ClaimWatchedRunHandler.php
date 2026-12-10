<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\ClaimWatchedRun;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Illuminate\Container\Attributes\Config;
use PhpOption\None;
use PhpOption\Option;
use App\Deprecated\Processes\Commands\ClaimWatchedRun\ClaimWatchedRunCommand;

/**
 * Consumes the run under the claim key, whoever started it; a run stopped or made stale before its claim is left.
 *
 * @deprecated
 */
final readonly class ClaimWatchedRunHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        #[Config('app.key')]
        private string $appKey,

    ) {}

    /**
     * @return Option<string>
     */
    public function handle(ClaimWatchedRunCommand $command): Option
    {
        $run = $this->run->acrossActors()->acrossProjects()->byId($command->processRunId)->resolve();

        if ($run->isStale()) {
            return None::create();
        }

        return Option::fromValue($run->consumeFor($command->claimKey, $this->appKey));
    }
}
