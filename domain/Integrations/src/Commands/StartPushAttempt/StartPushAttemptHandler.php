<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\StartPushAttempt;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\StartPushAttemptData;
use Domain\Integrations\Models\RepositoryPublication;

#[Handles(StartPushAttemptCommand::class)]
final readonly class StartPushAttemptHandler extends CommandHandler
{
    /**
     * The publication with its new push started.
     */
    public function handle(RepositoryPublication $publication, StartPushAttemptData $data): RepositoryPublication
    {
        $publication->startAttempt($data);

        return $publication;
    }
}
