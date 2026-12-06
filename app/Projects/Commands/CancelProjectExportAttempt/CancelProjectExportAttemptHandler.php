<?php

declare(strict_types=1);

namespace App\Projects\Commands\CancelProjectExportAttempt;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Projects\ProjectExportAttemptResolver;
use App\Support\Resolver\Attributes\Resolver;

final readonly class CancelProjectExportAttemptHandler implements CommandHandler
{
    public function __construct(
        #[Resolver(lock: true)]
        private ProjectExportAttemptResolver $projectExportAttemptResolver,
    ) {}

    public function handle(CancelProjectExportAttemptCommand $command): void
    {
        $found = $this->projectExportAttemptResolver->ofActor($command->attemptId)->optional()->resolve();

        if ($found->isDefined()) {
            $attempt = $found->get();
            $attempt->cancel();
        }
    }
}
