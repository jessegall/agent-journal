<?php

declare(strict_types=1);

namespace App\Projects\Commands\CancelProjectExportAttempt;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Models\ProjectExportAttempt;
use App\Resolvers\Projects\ProjectExportAttemptResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

final readonly class CancelProjectExportAttemptHandler implements CommandHandler
{
    /**
     * @param  ProjectExportAttemptResolver<mixed> & OptionResolver<ProjectExportAttempt>  $projectExportAttempt
     */
    public function __construct(
        #[Locked]
        #[Scoped([new IdScope(new EntryValue('command.attemptId'))])]
        private ProjectExportAttemptResolver&OptionResolver $projectExportAttempt,
    ) {}

    public function handle(CancelProjectExportAttemptCommand $command): void
    {
        $found = $this->projectExportAttempt->resolve();

        if ($found->isDefined()) {
            $attempt = $found->get();
            $attempt->cancel();
        }
    }
}
