<?php

declare(strict_types=1);

namespace App\Projects\Commands\CancelProjectExportAttempt;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Models\ProjectExportAttempt;
use App\Resolvers\Projects\ProjectExportAttemptResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use PhpOption\Option;

#[Scoped(ProjectExportAttempt::class, [new IdScope(new EntryValue('command.attemptId'))])]
final readonly class CancelProjectExportAttemptHandler implements CommandHandler
{
    /**
     * @param  ProjectExportAttemptResolver<Option<ProjectExportAttempt>>  $projectExportAttempt
     */
    public function __construct(
        #[Locked]
        #[ResolvesAs(ModelResolver::OPTION)]
        private ProjectExportAttemptResolver $projectExportAttempt,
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
