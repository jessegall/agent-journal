<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\CancelProjectExportAttempt;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Projects\Models\ProjectExportAttempt;
use App\Deprecated\Resolvers\Projects\ProjectExportAttemptResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use PhpOption\Option;
use App\Deprecated\Projects\Commands\CancelProjectExportAttempt\CancelProjectExportAttemptCommand;

/**
 * @deprecated
 */
final readonly class CancelProjectExportAttemptHandler implements CommandHandler
{
    /**
     * @param  ProjectExportAttemptResolver<Option<ProjectExportAttempt>>  $attempt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock]
        private ProjectExportAttemptResolver $attempt,

    ) {}

    public function handle(CancelProjectExportAttemptCommand $command): void
    {
        $found = $this->attempt->byId($command->attemptId)->resolve();

        if ($found->isDefined()) {
            $attempt = $found->get();

            $attempt->cancel();
        }
    }
}
