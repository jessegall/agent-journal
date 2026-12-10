<?php

declare(strict_types=1);

namespace App\Projects\Commands\CancelProjectExportAttempt;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Models\ProjectExportAttempt;
use App\Resolvers\Projects\ProjectExportAttemptResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use PhpOption\Option;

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
