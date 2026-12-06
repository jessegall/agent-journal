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

// ----------[ Resolver Scopes ]----------

#[Scoped(ProjectExportAttempt::class, [
    new IdScope(new EntryValue('command.attemptId')),
])]

// ----------[ Class ]----------

final readonly class CancelProjectExportAttemptHandler implements CommandHandler
{
    /**
     * @param  ProjectExportAttemptResolver<Option<ProjectExportAttempt>>  $attempt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::OPTION), Locked]
        private ProjectExportAttemptResolver $attempt,

    ) {}

    public function handle(CancelProjectExportAttemptCommand $command): void
    {
        $found = $this->attempt->resolve();

        if ($found->isDefined()) {
            $attempt = $found->get();
            $attempt->cancel();
        }
    }
}
