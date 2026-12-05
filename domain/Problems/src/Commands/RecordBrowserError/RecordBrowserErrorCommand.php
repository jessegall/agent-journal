<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\RecordBrowserError;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use Domain\Problems\Dtos\BrowserError;
use Domain\Problems\Policies\ProblemPolicy;

/**
 * The owner's browser reports an error the app's own scripts raised: it opens a problem, or counts as the same one
 * when that message from that source is already open.
 *
 * @extends Command<null>
 */
#[Authorize(ProblemPolicy::class, AccessType::Edit)]
final readonly class RecordBrowserErrorCommand extends Command
{
    public function __construct(
        public BrowserError $error,
    ) {}
}
