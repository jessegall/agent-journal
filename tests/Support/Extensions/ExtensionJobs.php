<?php

declare(strict_types=1);

namespace Tests\Support\Extensions;

use App\Engine\Drivers\Accounts\Jobs\WatchAccountLogin;
use App\Engine\Sessions\Jobs\PrepareProviderImage;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Machines\Jobs\FetchProgram;
use Domain\Toolkits\Jobs\ObserveToolkitTarget;
use Domain\Toolkits\Jobs\RunToolkitBuild;

/**
 * The jobs a walk over every call leaves undone, as an image is built and the program of an agent runs outside the
 * journal.
 */
final class ExtensionJobs
{
    public const array OUTSIDE = [
        FetchProgram::class,
        ObserveToolkitTarget::class,
        PrepareProviderImage::class,
        ReplyToMessage::class,
        RunToolkitBuild::class,
        StartWithNotice::class,
        WatchAccountLogin::class,
    ];
}
